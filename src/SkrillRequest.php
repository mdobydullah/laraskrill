<?php

namespace Obydul\LaraSkrill;

class SkrillRequest
{
    private $vars = [];

    public function __set($name, $value)
    {
        $this->vars[$name] = $value;
    }

    public function __get($name)
    {
        return $this->vars[$name] ?? null;
    }

    public function __isset($name)
    {
        return isset($this->vars[$name]);
    }

    public function __unset($name)
    {
        unset($this->vars[$name]);
    }

    public function toArray()
    {
        return $this->vars;
    }
}
