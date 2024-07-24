<?php

namespace Xin\Capsule;

use InvalidArgumentException;
use Xin\Support\Traits\Macroable;

abstract class Manager
{

    use WithConfig,
        WithContainer,
        Macroable {
        Macroable::__call as macroCall;
    }

    /**
     * @var array
     */
    protected $config = [];

    /**
     * @var array
     */
    protected $drivers = [];

    /**
     * The registered custom driver creators.
     *
     * @var array
     */
    protected $customCreators = [];

    /**
     * 默认的驱动键名
     */
    public const DEFAULT_DRIVER_KEY = 'driver';

    /**
     * 默认的驱动类型
     */
    public const DEFAULT_DRIVER_VALUE = 'default';

    /**
     * 驱动的列表键名
     */
    public const DRIVER_CONFIG_KEY = 'drivers';

    /**
     * Create a new Manager instance.
     * @param array $config
     * @noinspection PhpMissingParamTypeInspection
     */
    public function __construct(array $config = [])
    {
        $this->config = array_replace_recursive($this->config, $config);
    }

    /**
     * 自定义一个创建器
     *
     * @param string $driver
     * @param \Closure $callback
     * @return $this
     */
    public function extend($driver, \Closure $callback)
    {
        $this->customCreators[$driver] = $callback;

        return $this;
    }

    /**
     * 设置默认驱动
     * @param string $name
     */
    public function setDefaultDriver($name)
    {
        $this->setConfig('defaults.' . static::DEFAULT_DRIVER_KEY, $name);
    }

    /**
     * 获取所有已创建的驱动实例
     * @return array
     */
    public function getDrivers()
    {
        return $this->drivers;
    }

    /**
     * 清除所有已解析的驱动实例
     *
     * @return $this
     */
    public function forgetDrivers()
    {
        $this->drivers = [];

        return $this;
    }

    /**
     * Pass dynamic methods call onto Flysystem.
     *
     * @param string $method
     * @param array $parameters
     * @return mixed
     *
     * @throws \BadMethodCallException
     */
    public function __call($method, array $parameters)
    {
        if (static::hasMacro($method)) {
            return $this->macroCall($method, $parameters);
        }

        return $this->driver()->{$method}(...array_values($parameters));
    }

    /**
     * 获取一个驱动
     * @param string|null $name
     * @return mixed
     */
    public function driver($name = null)
    {
        $name = $name ?: $this->getDefaultDriver();

        return $this->drivers[$name] ?? $this->drivers[$name] = $this->createDriver($name);
    }

    /**
     * 获取默认驱动
     * @return string
     */
    public function getDefaultDriver()
    {
        return $this->getConfig('defaults.' . static::DEFAULT_DRIVER_KEY, static::DEFAULT_DRIVER_VALUE);
    }

    /**
     * 解决给定的驱动
     *
     * @param string $name
     *
     * @return mixed
     */
    protected function createDriver($name)
    {
        // 获取驱动相关配置
        $config = $this->getDriverConfig($name);

        // 检查驱动配置是否存在，如果不存在则需要抛出异常，由上层调用者进行接管异常并处理
        if (is_null($config)) {
            throw new InvalidArgumentException(static::class . " driver config [" . $this->getDriverConfigKey() . ".{$name}] is not defined.");
        }

        $instance = null;

        // 获取驱动名称，如果配置中不存在 driver 元素，则默认使用传递的 name
        $driver = $config['driver'] ?? $name;

        // 检查自定义驱动实例创建者是否存在，如果存在则使用驱动实例创建者创建实例
        // 否则则检查管理器是否存在创建驱动实例方法，如果存在则使用管理器提供的创建方法进行创建驱动实例
        if (isset($this->customCreators[$driver])) {
            $instance = $this->callCustomCreator($name, $driver, $config);
        } else {
            $createDriverMethod = 'create' . ucfirst($driver) . 'Driver';
            if (method_exists($this, $createDriverMethod)) {
                $instance = $this->{$createDriverMethod}($name, $config);
            } else {
                $createDefaultDriverMethod = 'createDefaultDriver';
                if (method_exists($this, $createDefaultDriverMethod)) {
                    $instance = $this->{$createDefaultDriverMethod}($name, $config);
                }
            }
        }

        // 如果实例存在则返回，并且尝试给驱动实例设置容器实例
        if ($instance) {
            $this->setDriverContainer($instance);

            return $instance;
        }


        throw new InvalidArgumentException(
            "The [$driver] driver in the [" . $this->getDriverConfigKey() . ".{$name}] configuration of " . static::class . " is not implemented."
        );
    }

    /**
     * 获取驱动配置
     * @param string $name
     * @return array|\ArrayAccess|mixed
     */
    public function getDriverConfig($name)
    {
        $key = $this->getDriverConfigKey();

        return $this->getConfig($name ? "{$key}.{$name}" : $key);
    }

    /**
     * 获取驱动配置的键名
     * @return string
     */
    protected function getDriverConfigKey()
    {
        return static::DRIVER_CONFIG_KEY;
    }

    /**
     * 调用一个自定义的创建器
     *
     * @param string $name
     * @param string $driver
     * @param array $config
     * @return mixed
     */
    protected function callCustomCreator($name, $driver, array $config)
    {
        return $this->customCreators[$driver]($name, $config);
    }

    /**
     * 给驱动设置容器实例
     * @param string $driver
     * @return void
     */
    protected function setDriverContainer($driver)
    {
        if (method_exists($driver, 'setContainer') && $container = $this->getContainer()) {
            $driver->setContainer($container);
        }
    }

}
