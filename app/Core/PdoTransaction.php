<?php

class PdoTransaction
{
    /** Retry only transactions that InnoDB reports as rolled back in full. */
    public static function retryDeadlocks(PDO $pdo, callable $operation): mixed
    {
        if ($pdo->inTransaction()) {
            return $operation();
        }
        for ($attempt = 1; ; $attempt++) {
            try {
                return self::run($pdo, $operation);
            } catch (PDOException $error) {
                if ((int)($error->errorInfo[1] ?? 0) !== 1213 || $attempt >= 4) {
                    throw $error;
                }
                usleep(random_int(1000, 12000) * $attempt);
            }
        }
    }

    public static function run(PDO $pdo, callable $operation): mixed
    {
        if ($pdo->inTransaction()) {
            return $operation();
        }

        $pdo->beginTransaction();
        try {
            $result = $operation();
            $pdo->commit();
            return $result;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
