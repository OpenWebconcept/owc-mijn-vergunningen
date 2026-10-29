<?php
/**
 * @license MIT
 *
 * Modified by plugin on 30-October-2026 using {@see https://github.com/BrianHenryIE/strauss}.
 */

namespace OWC\MijnVergunningen\Vendor_Prefixed\Laravel\SerializableClosure\Serializers;

use OWC\MijnVergunningen\Vendor_Prefixed\Laravel\SerializableClosure\Contracts\Serializable;
use OWC\MijnVergunningen\Vendor_Prefixed\Laravel\SerializableClosure\Exceptions\InvalidSignatureException;
use OWC\MijnVergunningen\Vendor_Prefixed\Laravel\SerializableClosure\Exceptions\MissingSecretKeyException;

class Signed implements Serializable
{
    /**
     * The signer that will sign and verify the closure's signature.
     *
     * @var \OWC\MijnVergunningen\Vendor_Prefixed\Laravel\SerializableClosure\Contracts\Signer|null
     */
    public static $signer;

    /**
     * The closure to be serialized/unserialized.
     *
     * @var \Closure
     */
    protected $closure;

    /**
     * Creates a new serializable closure instance.
     *
     * @param  \Closure  $closure
     * @return void
     */
    public function __construct($closure)
    {
        $this->closure = $closure;
    }

    /**
     * Resolve the closure with the given arguments.
     *
     * @return mixed
     */
    public function __invoke()
    {
        return call_user_func_array($this->closure, func_get_args());
    }

    /**
     * Gets the closure.
     *
     * @return \Closure
     */
    public function getClosure()
    {
        return $this->closure;
    }

    /**
     * Get the serializable representation of the closure.
     *
     * @return array
     *
     * @throws \OWC\MijnVergunningen\Vendor_Prefixed\Laravel\SerializableClosure\Exceptions\MissingSecretKeyException
     */
    public function __serialize()
    {
        if (! static::$signer) {
            throw new MissingSecretKeyException();
        }

        return static::$signer->sign(
            serialize(new Native($this->closure))
        );
    }

    /**
     * Restore the closure after serialization.
     *
     * @param  array{serializable: string, hash: string}  $signature
     * @return void
     *
     * @throws \OWC\MijnVergunningen\Vendor_Prefixed\Laravel\SerializableClosure\Exceptions\InvalidSignatureException
     * @throws \OWC\MijnVergunningen\Vendor_Prefixed\Laravel\SerializableClosure\Exceptions\MissingSecretKeyException
     */
    public function __unserialize($signature)
    {
        if (! static::$signer) {
            throw new MissingSecretKeyException();
        }

        if (! static::$signer->verify($signature)) {
            throw new InvalidSignatureException();
        }

        /** @var \OWC\MijnVergunningen\Vendor_Prefixed\Laravel\SerializableClosure\Contracts\Serializable $serializable */
        $serializable = unserialize($signature['serializable']);

        $this->closure = $serializable->getClosure();
    }
}
