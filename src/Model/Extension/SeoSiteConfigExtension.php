<?php

namespace PlasticStudio\SEO\Model\Extension;

use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Config\Config;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextField;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\TextareaField;
use DorsetDigital\SchemaManager\Model\Schema\WebsiteSchema;

/**
 * SeoSiteConfigExtension
 *
 * Updates the CMS site config with custom fields for SEO and Social sharing
 *
 * @package silverstripe-seo
 **/
class SeoSiteConfigExtension extends Extension
{
    /**
     * Array of extra CMS settings fields
     *
     * @since version 1.0.6
     *
     * @config array $db
     **/
    private static $db = [
        'OGSiteName'             => 'Varchar(512)',
        'TwitterHandle'          => 'Varchar(512)',
        'CreatorTwitterHandle'   => 'Varchar(512)',
        'FacebookAppID'          => 'Varchar(512)',
        'UseTitleAsMetaTitle'    => 'Boolean',
        'SchemaOrganisationDescription' => 'Text',
        'SchemaWebsiteDescription' => 'Text',
    ];

    /**
     * has_one relations
     *
     * @since version 1.0.0
     *
     * @config array $has_one
     **/
    private static $has_one = [
        'DefaultSocialImage' => Image::class
    ];

    /**
     * ownership relations
     *
     * @since version 1.0.0
     *
     * @config array $has_one
     **/
    private static $owns = [
        'DefaultSocialImage'
    ];

    /**
     * Defines the default values for the fields
     *
     * @var bool[]
     */
    private static $defaults = [
        'UseTitleAsMetaTitle' => true // Use the page title as the meta title by default
    ];

    /**
     * Adds extra fields for social config across networks
     *
     * @since version 1.0.6
     *
     * @param FieldList $fields The current FieldList object
     *
     * @return FieldList
     **/
    public function updateCMSFields(FieldList $fields)
    {
        $fields->addFieldToTab('Root.SEO', HeaderField::create(false, 'Meta'));
        $fields->addFieldToTab('Root.SEO', CheckboxField::create('UseTitleAsMetaTitle', 'Default Meta title to page title when Meta title empty?'));

        $fields->addFieldToTab('Root.SEO', HeaderField::create(false, 'Social Meta'));
        $fields->addFieldToTab('Root.SEO', TextField::create('OGSiteName', 'Open Graph Site Name'));
        $fields->addFieldToTab('Root.SEO', TextField::create('TwitterHandle', 'Twitter handle (no @)'));
        $fields->addFieldToTab('Root.SEO', TextField::create('CreatorTwitterHandle', 'Twitter creator handle (no @)'));
        $fields->addFieldToTab('Root.SEO', TextField::create('FacebookAppID', 'Facebook APP ID'));
        $uploader = UploadField::create('DefaultSocialImage', 'Default Social Image')
            ->setFolderName(Config::inst()->get('SocialImage', 'image_folder'))
            ->setAllowedFileCategories('image', 'image/supported')
            ->setDescription('Minimum size - 1200w x 630h pixels. Used in og:image and twitter:image meta when social image not set on page / model');
        $fields->addFieldToTab('Root.SEO', $uploader);

        if (SeoPageExtension::excludeSiteFromIndexing()) {
            $noindex_domains = Config::inst()->get('PlasticStudio\SEO', 'noindex_domains');
            $message = '<div class="message warning">This domain has been configured to be excluded from indexing by robots like Google etc. Excluded domains are:';
            $message .= '<ul>';
            foreach ($noindex_domains as $domain) {
                $message .= '<li>'.$domain.'</li>';
            }
            $message .= '</ul></div>';

            $fields->addFieldToTab('Root.SEO', HeaderField::create(false, 'Indexing'));
            $fields->addFieldToTab('Root.SEO', LiteralField::create(false, $message));
        }

        $fields->addFieldsToTab(
            'Root.Schema',
            [
                TextareaField::create('SchemaOrganisationDescription','Organisation description')
                    ->setDescription('A description of the organisation as a whole, used in structured data.'),
                TextareaField::create('SchemaWebsiteDescription','Website description')
                    ->setDescription('A description of the website as a whole, used in structured data.')
            ]
        );

        return $fields;
    }

    /**
     * Add overall website description to organisation schema
     * @param array &$entities 
     * @return void 
     */
    public function updateSchemaManagerEntities(array &$entities): void
    {
        $websiteDescription = $this->owner->SchemaWebsiteDescription ?? '';
        $organisationDescription = $this->owner->SchemaOrganisationDescription ?? '';

        foreach ($entities as $entity) {

            if($entity instanceof OrganisationSchema) {
                $entity->update([
                    'description' => $organisationDescription,
                ]);
            }

            if ($entity instanceof WebsiteSchema) {
                $entity->update([
                    'description' => $websiteDescription,
                ]);
            }
        }
    }
}
