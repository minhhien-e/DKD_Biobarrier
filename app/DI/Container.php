<?php

class Container
{
    private array $bindings = [];

    private array $instances = [];

    /**
     * Đăng ký binding (tạo instance mới mỗi lần gọi make).
     */
    public function bind(string $abstract, callable|string $concrete): void
    {
        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'shared' => false,
        ];
    }

    /**
     * Đăng ký singleton (chỉ khởi tạo 1 lần duy nhất và tái sử dụng).
     */
    public function singleton(string $abstract, callable|string $concrete): void
    {
        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'shared' => true,
        ];
    }

    /**
     * Đăng ký trực tiếp một object đã khởi tạo sẵn.
     */
    public function instance(string $abstract, object $instance): void
    {
        $this->instances[$abstract] = $instance;
    }

    public function has(string $abstract): bool
    {
        return isset($this->instances[$abstract]) || isset($this->bindings[$abstract]);
    }

    /**
     * Khởi tạo và tự động inject dependency (auto-wiring qua Reflection).
     */
    public function make(string $abstract): object
    {
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        $concrete = $this->bindings[$abstract]['concrete'] ?? $abstract;
        $shared = $this->bindings[$abstract]['shared'] ?? false;

        if (is_callable($concrete)) {
            $object = $concrete($this);
        } else {
            $object = $this->build($concrete);
        }

        if ($shared) {
            $this->instances[$abstract] = $object;
        }

        return $object;
    }

    private function build(string $className): object
    {
        if (!class_exists($className)) {
            throw new RuntimeException("DI Container: Class '{$className}' does not exist.");
        }

        $reflection = new ReflectionClass($className);

        if (!$reflection->isInstantiable()) {
            throw new RuntimeException("DI Container: Class '{$className}' is not instantiable (check interface binding).");
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return new $className();
        }

        $dependencies = [];
        foreach ($constructor->getParameters() as $param) {
            $type = $param->getType();

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $dependencies[] = $this->make($type->getName());
            } elseif ($param->isDefaultValueAvailable()) {
                $dependencies[] = $param->getDefaultValue();
            } else {
                throw new RuntimeException(
                    "DI Container: Cannot resolve parameter '\${$param->getName()}' in {$className}::__construct()."
                );
            }
        }

        return $reflection->newInstanceArgs($dependencies);
    }
}
