<?php
/**
 * @license MIT
 *
 * Modified by plugin on 30-October-2026 using {@see https://github.com/BrianHenryIE/strauss}.
 */

namespace OWC\MijnVergunningen\Vendor_Prefixed\Laravel\SerializableClosure\Support;

class SelfReference
{
    /**
     * The unique hash representing the object.
     *
     * @var string|int
     */
    public $hash;

    /**
     * Creates a new self reference instance.
     *
     * @param  string|int  $hash
     * @return void
     */
    public function __construct($hash)
    {
        $this->hash = $hash;
    }
}
