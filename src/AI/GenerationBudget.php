<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\AI;

use Hrabosh\A2uiBundle\View\AtomicFile;
use Hrabosh\A2uiBundle\View\ViewContextProviderInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/** Single-host budget in integer units. Use tokens or configure per-token prices in subunits. */
final readonly class GenerationBudget
{
    private AtomicFile $ledger;

    public function __construct(
        private ViewContextProviderInterface $contexts,
        private RateLimiterFactoryInterface $minute,
        private RateLimiterFactoryInterface $day,
        string $directory,
        private int $userLimit = 200000,
        private int $tenantLimit = 1000000,
        private int $maxInput = 32768,
        public int $maxOutput = 4096,
        private int $concurrent = 2,
        private int $inputCost = 1,
        private int $outputCost = 1,
    ) {
        if (min($userLimit, $tenantLimit, $maxInput, $maxOutput, $concurrent, $inputCost, $outputCost) < 1) {
            throw new \InvalidArgumentException('Positive generation limits required.');
        }
        $this->ledger = new AtomicFile($directory);
    }

    /**
     * Reserve before network I/O. Call the returned settlement exactly once in finally.
     * Missing or invalid usage keeps the full charge. Input is a conservative token estimate.
     *
     * @return \Closure(?int, ?int): void
     */
    public function reserve(int $input): \Closure
    {
        $scope = $this->contexts->current();
        $user = $scope->key();
        if ($input < 1 || $input > $this->maxInput) {
            throw new BudgetExceeded('Request exceeds the configured AI input limit.');
        }
        if (!$this->minute->create($user)->consume()->isAccepted() || !$this->day->create($user)->consume()->isAccepted()) {
            throw new BudgetExceeded('AI request limit reached. Try again later.');
        }
        $month = gmdate('Y-m');
        $key = 'ai:' . $scope->tenant;
        $id = 'r_' . bin2hex(random_bytes(16));
        $hold = $this->maxInput * $this->inputCost + $this->maxOutput * $this->outputCost;
        $this->ledger->access($key, function (string $json) use ($month, $id, $user, $hold): string {
            $data = self::parse($json);
            $active = 0;
            foreach ($data as $period => &$values) {
                foreach ($values['open'] as $token => $expiry) {
                    if ($expiry <= time()) {
                        unset($values['open'][$token]);
                    } else {
                        ++$active;
                    }
                }
                if ($month !== $period && !$values['open']) {
                    unset($data[$period]);
                }
            }
            unset($values);
            $usage = $data[$month] ?? ['users' => [], 'open' => []];
            $new = ($usage['users'][$user] ?? 0) + $hold;
            if ($active >= $this->concurrent || $new > $this->userLimit || array_sum($usage['users']) + $hold > $this->tenantLimit) {
                throw new BudgetExceeded('AI budget or concurrent request limit reached.');
            }
            $usage['users'][$user] = $new;
            $usage['open'][$id] = time() + 300;
            $data[$month] = $usage;

            return json_encode($data, JSON_THROW_ON_ERROR);
        });

        return function (?int $actualInput, ?int $actualOutput) use ($key, $month, $id, $user, $hold): void {
            $this->ledger->access($key, function (string $json) use ($actualInput, $actualOutput, $month, $id, $user, $hold): string {
                $data = self::parse($json);
                if (!isset($data[$month]['open'][$id], $data[$month]['users'][$user])) {
                    return $json;
                }
                unset($data[$month]['open'][$id]);
                if (null !== $actualInput && null !== $actualOutput && min($actualInput, $actualOutput) >= 0) {
                    $data[$month]['users'][$user] += $actualInput * $this->inputCost + $actualOutput * $this->outputCost - $hold;
                }

                return json_encode($data, JSON_THROW_ON_ERROR);
            });
        };
    }

    /** @return array<string, array{users: array<string, int>, open: array<string, int>}> */
    private static function parse(string $json): array
    {
        $data = json_decode($json, true, 6, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new \UnexpectedValueException('Invalid ledger.');
        }
        $result = [];
        foreach ($data as $month => $entry) {
            if (!is_string($month) || !is_array($entry)) {
                throw new \UnexpectedValueException('Invalid ledger entry.');
            }
            $result[$month] = ['users' => self::integers($entry['users'] ?? null), 'open' => self::integers($entry['open'] ?? null)];
        }

        return $result;
    }

    /** @return array<string, int> */
    private static function integers(mixed $values): array
    {
        if (!is_array($values)) {
            throw new \UnexpectedValueException('Missing ledger values.');
        }
        $result = [];
        foreach ($values as $key => $value) {
            if (!is_string($key) || !is_int($value) || $value < 0) {
                throw new \UnexpectedValueException('Invalid ledger value.');
            }
            $result[$key] = $value;
        }

        return $result;
    }
}
