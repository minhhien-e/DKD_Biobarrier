<?php

class PdoTransaction
{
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
