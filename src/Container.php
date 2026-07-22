<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager;

use Psr\Container\ContainerInterface;

class Container implements ContainerInterface {

	private array $entries  = array();
	private array $resolved = array();

	public function __construct() {
		$this->registerDefaults();
	}

	/**
	 * Register default services.
	 */
	private function registerDefaults(): void {
		// Register core services here
		// Example: $this->set(RequestRepository::class, new RequestRepository());
	}

	/**
	 * Set a service entry.
	 */
	public function set( string $id, callable|object $entry ): void {
		$this->entries[ $id ] = $entry;
		unset( $this->resolved[ $id ] );
	}

	/**
	 * Get a service entry.
	 */
	public function get( string $id ): mixed {
		if ( ! $this->has( $id ) ) {
			throw new \InvalidArgumentException( "Service not found: {$id}" );
		}

		if ( ! isset( $this->resolved[ $id ] ) ) {
			$entry                 = $this->entries[ $id ];
			$this->resolved[ $id ] = is_callable( $entry ) ? $entry( $this ) : $entry;
		}

		return $this->resolved[ $id ];
	}

	/**
	 * Check if a service entry exists.
	 */
	public function has( string $id ): bool {
		return isset( $this->entries[ $id ] );
	}

	/**
	 * Resolve a class with dependencies.
	 */
	public function resolve( string $class, array $arguments = array() ): object {
		$reflection  = new \ReflectionClass( $class );
		$constructor = $reflection->getConstructor();

		if ( $constructor === null ) {
			return new $class( ...$arguments );
		}

		$parameters   = $constructor->getParameters();
		$dependencies = array();

		foreach ( $parameters as $parameter ) {
			$type = $parameter->getType();

			if ( $type instanceof \ReflectionNamedType && ! $type->isBuiltin() ) {
				$dependencies[] = $this->get( $type->getName() );
			} elseif ( $parameter->isDefaultValueAvailable() ) {
				$dependencies[] = $parameter->getDefaultValue();
			} else {
				throw new \RuntimeException( "Cannot resolve dependency: {$parameter->getName()}" );
			}
		}

		return new $class( ...$dependencies, ...$arguments );
	}
}
