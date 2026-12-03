<?php
declare(strict_types=1);
namespace Neos\DocTools\Domain\Service;

/*
 * This file is part of the Neos.DocTools package.
 *
 * (c) Contributors of the Neos Project - www.neos.io
 *
 * This package is Open Source Software. For the full copyright and license
 * information, please view the LICENSE file which was distributed with this
 * source code.
 */

use Neos\DocTools\Domain\Model\ArgumentDefinition;
use Neos\Flow\Reflection\PropertyReflection;

/**
 * Neos.DocTools parser for Flow Annotation classes.
 */
class FlowAnnotationClassParser extends AbstractClassParser
{
    protected function parseTitle(): string
    {
        return substr($this->className, strrpos($this->className, '\\') + 1);
    }

    protected function parseDescription(): string
    {
        $description = $this->classReflection->getDescription();
        $matches = [];
        preg_match('/@Target\(["{](.*)["}]\)$/m', $this->classReflection->getDocComment(), $matches);
        if (isset($matches[1])) {
            $targets = strtr($matches[1], ['"' => '']);
            $description .= chr(10) . chr(10) . ':Applicable to: ' . ucwords(strtolower($targets)) . chr(10);
        }

        return $description;
    }

    protected function parseArgumentDefinitions(): array
    {
        $options = [];
        $classDefaultProperties = $this->classReflection->getDefaultProperties();
        $constructorParameters = [];
        if ($this->classReflection->hasMethod('__construct')) {
            foreach ($this->classReflection->getConstructor()->getParameters() as $parameter) {
                $constructorParameters[$parameter->getName()] = $parameter;
            }
        }
        foreach ($this->classReflection->getProperties() as $propertyReflection) {
            $propertyName = $propertyReflection->getName();
            if ($propertyReflection->isPromoted()) {
                $parameter = $constructorParameters[$propertyName];
                $defaultValue = $parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : null;
            } else {
                $defaultValue = $classDefaultProperties[$propertyName] ?? null;
            }
            $options[] = new ArgumentDefinition($propertyName, $this->parsePropertyType($propertyReflection), $propertyReflection->getDescription(), true, $defaultValue);
        }

        return $options;
    }

    /**
     * Annotation classes declare their properties either with a @var tag or,
     * since Flow 9, with a native type on a promoted constructor argument.
     */
    private function parsePropertyType(PropertyReflection $propertyReflection): string
    {
        if ($propertyReflection->isTaggedWith('var')) {
            $varTags = $propertyReflection->getTagValues('var');
            return (string)array_shift($varTags);
        }

        return (string)$propertyReflection->getType();
    }
}
