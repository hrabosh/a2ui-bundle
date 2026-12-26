<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Doctrine;

use Doctrine\ORM\QueryBuilder;
use Hrabosh\A2uiBundle\Data\QueryableSourceInterface;
use Hrabosh\A2uiBundle\View\ViewParameters;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/** Create per request from a pre-authorized single-root SELECT with WHERE constraints. */
final readonly class DoctrineSource implements QueryableSourceInterface
{
    /** @var array<string, Field> */
    private array $fields;
    /** @var array<string, mixed> */
    private array $schema;
    private string $alias;
    private string $identifier;
    private QueryBuilder $scope;

    public function __construct(QueryBuilder $scope, ?AuthorizationCheckerInterface $authorization = null, private ?ViewParameters $parameters = null)
    {
        if (1 !== count($scope->getRootEntities()) || $scope->getDQLPart('join') || $scope->getDQLPart('groupBy')
            || $scope->getDQLPart('having') || null !== $scope->getMaxResults() || $scope->getFirstResult()) {
            throw new \InvalidArgumentException('Expected one unpaginated root with no joins or grouping.');
        }
        foreach ($scope->getParameters() as $parameter) {
            if (str_starts_with($parameter->getName(), 'a2ui_')) {
                throw new \InvalidArgumentException('Reserved parameter namespace.');
            }
        }
        $this->scope = clone $scope;
        $this->alias = $scope->getRootAliases()[0];
        $metadata = $scope->getEntityManager()->getClassMetadata($scope->getRootEntities()[0]);
        $this->identifier = $metadata->getSingleIdentifierFieldName();
        $class = new \ReflectionClass($metadata->getName());
        $resource = $class->getAttributes(Resource::class)[0] ?? null;
        if (null !== $resource && !$authorization?->isGranted($resource->newInstance()->permission, $metadata->getName())) {
            throw new \DomainException('Access to this source is not granted.');
        }
        $fields = $schema = [];
        foreach ($metadata->getFieldNames() as $name) {
            if (!$class->hasProperty($name)) {
                continue;
            }
            $attribute = $class->getProperty($name)->getAttributes(Field::class)[0] ?? null;
            if (null === $attribute) {
                continue;
            }
            $field = $attribute->newInstance();
            if (null !== $field->permission && !$authorization?->isGranted($field->permission, $metadata->getName())) {
                continue;
            }
            $type = $metadata->getTypeOfField($name);
            $number = in_array($type, ['integer', 'smallint', 'bigint', 'float', 'decimal'], true);
            if ((!$number && !in_array($type, ['string', 'ascii_string', 'text', 'boolean', 'date', 'date_immutable', 'datetime', 'datetime_immutable'], true))
                || (!$number && ($field->aggregates || null !== $field->unit || null !== $field->currency || null !== $field->precision)) || ($field->searchable && !in_array($type, ['string', 'ascii_string', 'text'], true))) {
                throw new \InvalidArgumentException('Unsupported field or aggregation: ' . $name);
            }
            $fields[$name] = $field;
            $label = $field->label ?? ucfirst(strtolower(preg_replace('/(?<=[a-z0-9])(?=[A-Z])|_+/', ' ', $name) ?? $name));
            $schema[$name] = ['type' => $type, 'label' => $label] + array_diff_key(get_object_vars($field), ['permission' => true, 'exposeToAi' => true]);
        }
        if (!isset($fields[$this->identifier])) {
            throw new \InvalidArgumentException('Expose a single scalar identifier.');
        }
        $this->fields = $fields;
        $this->schema = $schema;
    }

    public function schema(): array
    {
        return $this->schema;
    }

    /** @return array<string, mixed> */
    public function aiSchema(): array
    {
        return array_intersect_key($this->schema, array_filter($this->fields, static fn (Field $field): bool => $field->exposeToAi));
    }

    public function read(): array
    {
        return $this->query([]);
    }

    public function query(array $input): array
    {
        $page = $input['page'] ?? 1;
        $size = $input['size'] ?? 10;
        $sort = $input['sort'] ?? null;
        $direction = $input['direction'] ?? 'asc';
        $groups = $input['groups'] ?? [];
        $filters = $input['filters'] ?? [];
        $ranges = $input['ranges'] ?? [];
        $search = $input['query'] ?? '';
        if (array_diff_key($input, array_flip(['page', 'size', 'sort', 'direction', 'groups', 'filters', 'query', 'ranges']))
            || !is_int($page) || $page < 1 || $page > 1000000 || !is_int($size) || $size < 1 || $size > 100
            || (null !== $sort && (!is_string($sort) || !($this->fields[$sort]->sortable ?? false)))
            || !in_array($direction, ['asc', 'desc'], true) || !is_array($filters) || !is_array($ranges)
            || !is_array($groups) || !array_is_list($groups) || count($groups) > 5
            || !is_string($search) || strlen($search) > 512) {
            throw new \InvalidArgumentException('Invalid query options.');
        }

        $query = clone $this->scope;
        $query->resetDQLPart('orderBy');
        $root = $this->alias . '.';
        foreach ($filters as $field => $value) {
            if (!($this->fields[$field]->filterable ?? false) || !is_scalar($value) || strlen((string) $value) > 512) {
                throw new \InvalidArgumentException('Invalid filter.');
            }
            if (is_string($value) && null !== $this->parameters) {
                $value = $this->parameters->resolve($value);
            }
            $query->andWhere($root . $field . ' = :a2ui_f_' . $field)->setParameter('a2ui_f_' . $field, $value);
        }
        foreach ($ranges as $field => $bounds) {
            if (!($this->fields[$field]->filterable ?? false) || !is_array($bounds) || !$bounds || array_diff_key($bounds, ['from' => true, 'to' => true])) {
                throw new \InvalidArgumentException('Invalid range.');
            }
            foreach ($bounds as $side => $value) {
                if (!is_string($value) || strlen($value) > 128) {
                    throw new \InvalidArgumentException('Invalid bound.');
                }
                $param = 'a2ui_' . $side . '_' . $field;
                $operator = 'from' === $side ? ' >= :' : ' <= :';
                $query->andWhere($root . $field . $operator . $param)->setParameter($param, $this->parameters?->resolve($value) ?? $value);
            }
        }
        $columns = $searchable = [];
        $stats = ['COUNT(' . $root . $this->identifier . ') AS a2ui_count'];
        foreach ($this->fields as $name => $field) {
            $columns[] = $root . $name . ' AS a2ui_' . $name;
            if ($field->searchable) {
                $searchable[] = $root . $name;
            }
            foreach ($field->aggregates as $op) {
                $stats[] = strtoupper($op) . '(' . $root . $name . ') AS a2ui_' . $op . '_' . $name;
            }
        }
        $terms = preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($terms) > 12 || ($terms && !$searchable)) {
            throw new \InvalidArgumentException('Invalid search.');
        }
        foreach ($terms as $i => $term) {
            $key = 'a2ui_q_' . $i;
            $conditions = array_map(static fn (string $column): string => 'LOCATE(LOWER(:' . $key . '), LOWER(' . $column . ')) > 0', $searchable);
            $query->andWhere('(' . implode(' OR ', $conditions) . ')')->setParameter($key, $term);
        }
        $buckets = [];
        foreach ($groups as $field) {
            if (!is_string($field) || !($this->fields[$field]->groupable ?? false)) {
                throw new \InvalidArgumentException('Invalid group.');
            }
            $builder = (clone $query)->select($root . $field . ' AS a2ui_key', ...$stats)
                ->groupBy($root . $field)->orderBy($root . $field)->setMaxResults(101);
            $buckets[$field] = self::results($builder);
            if (count($buckets[$field]) > 100) {
                throw new \OverflowException('Too many groups.');
            }
        }
        $totals = self::results((clone $query)->select(...$stats))[0];
        $total = (int) $totals['count'];
        $page = min($page, max(1, (int) ceil($total / $size)));
        if (null !== $sort) {
            $query->orderBy($root . $sort, strtoupper($direction));
        }
        if ($sort !== $this->identifier) {
            $query->addOrderBy($root . $this->identifier, 'ASC');
        }
        $query->select(...$columns)->setFirstResult(($page - 1) * $size)->setMaxResults($size);

        return ['rows' => self::results($query), 'page' => $page, 'size' => $size, 'total' => $total, 'totals' => $totals, 'groups' => $buckets];
    }

    /** @return list<array<string, scalar|null>> */
    private static function results(QueryBuilder $query): array
    {
        $result = [];
        foreach ($query->getQuery()->getScalarResult() as $record) {
            if (!is_array($record)) {
                throw new \UnexpectedValueException('Expected scalar result.');
            }
            $row = [];
            foreach ($record as $key => $value) {
                if ($value instanceof \DateTimeInterface) {
                    $value = $value->format('Y-m-d H:i:s');
                }
                if (!is_string($key) || (!is_scalar($value) && null !== $value)) {
                    throw new \UnexpectedValueException('Expected named scalar.');
                }
                $row[substr($key, 5)] = $value;
            }
            $result[] = $row;
        }

        return $result;
    }
}
