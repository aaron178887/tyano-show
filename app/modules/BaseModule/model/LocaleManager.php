<?php

namespace CMS\Model;


use Kdyby\Translation\Translator;
use Nette\Database\Connection;
use Nette\Database\DriverException;

/**
 * Class LocaleManager
 * @package CMS\Model
 */
class LocaleManager
{

	/** @var array */
	protected $translate;

	/** @var  string */
	protected $localeDir;

	/** @var ConfigManager */
	protected $clientConfig;

	/** @var NeonManager  */
	protected $neonManager;

	/** @var Connection */
	protected $connection;

	/** @var Translator */
	protected $translator;

	/**
	 * Translator catalogue name
	 */
	const CATALOGUE = 'front';

	/**
	 * @param array $translate
	 * @param $localeDir
	 * @param ConfigManager $clientConfig
	 * @param NeonManager $neonManager
	 * @param Connection $connection
	 * @param Translator $translator
	 */
	public function __construct(array $translate, $localeDir, ConfigManager $clientConfig, NeonManager $neonManager, Connection $connection, Translator $translator)
	{
		$this->translate = $translate;
		$this->localeDir = $localeDir;
		$this->clientConfig = $clientConfig;
		$this->neonManager = $neonManager;
		$this->connection = $connection;
		$this->translator = $translator;
	}

	/**
	 * @return Translator
	 */
	public function getTranslator()
	{
		return $this->translator;
	}

	/**
	 * @return string
	 */
	public function getDefaultLocale()
	{
		return $this->translator->getDefaultLocale();
	}

	/**
	 * @return array
	 */
	public function getLocales()
	{
		return $this->clientConfig->getConfig()['translation']['whitelist'];
	}

	/**
	 * @param $locale
	 * @return bool
	 */
	public function isLocale($locale)
	{
		return in_array($locale, $this->getLocales());
	}

	/**
	 * @param string $locale
	 * @return string
	 */
	public function getCataloguePath($locale)
	{
		return $this->localeDir . '/' . self::CATALOGUE . '.' . $locale . '.neon';
	}

	/**
	 * @param $locale
	 * @throws \Exception
	 */
	public function addLocale($locale)
	{
		$config = $this->clientConfig->getConfig();

		if ( in_array($locale, $config['translation']['whitelist']) )
			throw new \Exception('This locale is already used.');

		$config['translation']['whitelist'][] = $locale;
		$this->clientConfig->saveConfig($config);

		touch($this->getCataloguePath($locale));

		foreach ( $this->translate as $tableName => $columns )
			foreach ( $columns as $columnName => $datatype )
				try {
					@$this->connection->query('ALTER TABLE ' . $tableName . ' ADD ' . $columnName . '_' . $locale . ' ' . $datatype . ' AFTER ' . $columnName);
				} catch ( DriverException $e ) {
					// column already exists
				}
	}

	/**
	 * @param $locale
	 * @throws \Exception
	 */
	public function deleteLocale($locale)
	{
		$config = $this->clientConfig->getConfig();

		if ( !in_array($locale, $config['translation']['whitelist']) )
			throw new \Exception('This locale doesn\'t exists.');

		$config['translation']['whitelist'] = array_diff($config['translation']['whitelist'], [$locale]);
		$this->clientConfig->saveConfig($config);

		unlink($this->getCataloguePath($locale));

		foreach ( $this->translate as $tableName => $columns )
			foreach ( $columns as $columnName => $datatype )
				try {
					$this->connection->query('ALTER TABLE ' . $tableName . ' DROP ' . $columnName . '_' . $locale);
				} catch ( DriverException $e ) {
					// column doesnt exists
				}
	}

	/**
	 * @param string $locale
	 * @return mixed
	 */
	public function getDictionary($locale)
	{
		return $this->neonManager->decodeFile($this->getCataloguePath($locale));
	}

	/**
	 * @param string $locale
	 * @param array $data
	 */
	public function saveDictionary($locale, $data)
	{
		file_put_contents('nette.safe://' . $this->getCataloguePath($locale), $this->neonManager->encode($data));
	}

	/**
	 * @return array
	 */
	public function getDictionaries()
	{
		$dictionary = [];

		foreach ( $this->getLocales() as $locale ) {
			$dict = $this->neonManager->decodeFile($this->getCataloguePath($locale));

			if ( is_array($dict) )
				foreach ( $dict as $key => $phrase )
					$dictionary[$key][$locale] = $phrase;
		}

		return $dictionary;
	}

	/**
	 * @param $column
	 * @param $locale
	 * @return string
	 */
	public function getColumnNameByLocale($column, $locale)
	{
		if ( $locale == $this->getDefaultLocale() )
			return $column;

		return $column . '_' . $locale;
	}

	/**
	 * @param $column
	 * @return string
	 */
	public function getColumnName($column)
	{
		$locale = $this->translator->getLocale();

		return $this->getColumnNameByLocale($column, $locale);
	}
}
