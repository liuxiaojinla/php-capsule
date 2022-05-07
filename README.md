# capsule

#### 介绍

快速开始你的应用开发。内置基础驱动管理器、服务等通用控件，开发你的多驱动类包吧。

#### 安装教程

`composer require xin/capsule`

#### 使用说明

```php
class Rebot extends Manager {

	/**
	 * @inerhitDoc
	 */
	public function getDefaultDriver()
	{
		return $this->getConfig('defaults.robot', 'default');
	}

	/**
	 * @inerhitDoc
	 */
	public function setDefaultDriver($name)
	{
		$this->setConfig('defaults.robot', $name);
	}

	/**
	 * @inerhitDoc
	 */
	public function getDriverConfig($name)
	{
		$key = 'robots';

		return $this->getConfig($name ? "{$key}.{$name}" : $key);
	}
}
```

#### 参与贡献

1. Fork 本仓库
2. 新建 Feat_xxx 分支
3. 提交代码
4. 新建 Pull Request

#### 特技

1. 使用 Readme\_XXX.md 来支持不同的语言，例如 Readme\_en.md, Readme\_zh.md
