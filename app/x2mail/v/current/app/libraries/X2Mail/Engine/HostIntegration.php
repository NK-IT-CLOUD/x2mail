<?php

namespace X2Mail\Engine;

/** Assets come from the installed application, never from the writable data directory. */
abstract class HostIntegration
{
	protected const ROOT = '';
	protected const JS = [];
	protected const CSS = [];
	protected const TEMPLATES = [];

	final public function hash(): string
	{
		return \md5(APP_VERSION . ':' . static::class);
	}

	private function bundle(array $files): string
	{
		$parts = [];
		foreach ($files as $file) {
			$content = \file_get_contents(static::ROOT . '/' . $file);
			if (false === $content) {
				throw new \RuntimeException("Missing integration asset: {$file}");
			}
			$parts[] = $content;
		}
		return \implode("\n", $parts);
	}

	final public function compileJs(): string
	{
		return $this->bundle(static::JS);
	}

	final public function compileCss(): string
	{
		return $this->bundle(static::CSS);
	}

	final public function addTemplates(array &$templates): void
	{
		foreach (static::TEMPLATES as $name) {
			$templates[$name] = static::ROOT . '/templates/' . $name . '.html';
		}
	}

	abstract public function appData(array &$data): void;
	abstract public function addressBook(): ?object;

	public function language(string &$language): void {}
	public function translations(string $language, array &$strings): void {}
	public function attachments(AttachmentsAction $data): void {}
	public function json(string $method): ?array { return null; }
}
