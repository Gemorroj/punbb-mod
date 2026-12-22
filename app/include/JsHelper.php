<?php

class JsHelper
{
    /** @var string[] */
    protected array $js = [];
    /** @var string[] */
    protected array $jsInternal = [];
    private static ?self $instance = null;

    private function __construct()
    {
    }

    private function __clone()
    {
    }

    public static function getInstance(): self
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function add(string $path): void
    {
        if (!\in_array($path, $this->js, true)) {
            $this->js[] = $path;
        }
    }

    public function addFirst(string $path): void
    {
        if (!\in_array($path, $this->js, true)) {
            \array_unshift($this->js, $path);
        }
    }

    public function addInternal(string $script): void
    {
        if (!\in_array($script, $this->jsInternal, true)) {
            $this->jsInternal[] = $script;
        }
    }

    public function headerOut(): string
    {
        $str = '';
        foreach ($this->js as $file) {
            $str .= '<script src="'.$file.'"></script>';
        }
        foreach ($this->jsInternal as $script) {
            $str .= '<script>'.$script.'</script>';
        }

        return $str;
    }

    public function count(): int
    {
        return \count($this->js);
    }

    public function countInternal(): int
    {
        return \count($this->jsInternal);
    }
}
