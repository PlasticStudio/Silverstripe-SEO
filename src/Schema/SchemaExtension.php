<?php

namespace PlasticStudio\SEO\Schema;

use SilverStripe\Core\Extension;
use PlasticStudio\SEO\Schema\SchemaProvider;
use DorsetDigital\SchemaManager\Model\Schema\WebPageSchema;

class SchemaExtension extends Extension
{
    public function updateSchemaManagerEntities(array &$entities): void
    {
        $page = $this->owner;

        // Allow page schema customisation
        $this->owner->extend(
            'updatePageSchemaEntities',
            $entities
        );

        // Override WebPage description
        $description = $page->SchemaDescription
            ?: $page->MetaDescription;

        if ($description) {
            foreach ($entities as $entity) {
                if ($entity instanceof WebPageSchema) {
                    $entity->setDescription($description);
                    break;
                }
            }
        }

        // Page level schemas defined on an individual site
        if ($page instanceof SchemaProvider) {
            foreach ($page->getSchemaEntities() as $schema) {
                $entities[] = $schema;
            }
        }

        // Elemental schemas

        if (!$page->ElementalArea()->exists()) {
            return;
        }

        foreach ($page->ElementalArea()->Elements() as $element) {
            if (!$element instanceof SchemaProvider) {
                continue;
            }

            foreach ($element->getSchemaEntities() as $schema) {
                $entities[] = $schema;
            }
        }

    }
}