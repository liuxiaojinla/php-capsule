<?php

namespace Xin\Capsule;

use Psr\Container\ContainerInterface;

trait WithContainer
{

	/**
	 * @var ContainerInterface
	 */
	protected $container;

	/**
	 * @return ContainerInterface
	 */
	public function getContainer()
	{
		return $this->container;
	}

	/**
	 * @param ContainerInterface $container
	 */
	public function setContainer(ContainerInterface $container)
	{
		$this->container = $container;
	}

	/**
	 * 生成类实例
	 * @template T
	 * @param string|class-string<T> $abstract 类名或者标识
	 * @param array $args
	 * @return T|object
	 * @noinspection PhpDocMissingThrowsInspection
	 */
	protected function makeClassInstance($abstract, $args = [])
	{
		$container = $this->getContainer();

		if (method_exists($container, 'make')) {
			return $container->make($abstract, $args);
		}

		if (method_exists($abstract, '__make')) {
			return call_user_func_array([$abstract, '__make'], $args);
		}

		return $container->get($abstract);
	}

}
