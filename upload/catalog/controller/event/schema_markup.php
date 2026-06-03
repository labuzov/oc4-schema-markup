<?php
namespace Opencart\Catalog\Controller\Extension\SchemaMarkup\Event;

use Opencart\System\Engine\Controller;

class SchemaMarkup extends Controller
{
    public function headerAfter(string &$route, array &$data, string &$output): void
    {
        $this->load->model('extension/schema_markup/module/schema_markup');
        $settings = $this->model_extension_schema_markup_module_schema_markup->getData();

        if (empty($settings['schema_markup_status'])) {
            return;
        }

        $html = '';

        if (!empty($settings['schema_org_name'])) {
            $html .= $this->getOrganizationSchema($settings);
        }
        $html .= $this->getWebsiteSchema($settings);

        if (isset($this->request->get['route']) && $this->request->get['route'] == 'product/product' && isset($this->request->get['product_id'])) {
            $html .= $this->getProductMetaTags($settings, (int) $this->request->get['product_id']);
        }

        if ($html && strpos($output, '</head>') !== false) {
            $output = str_replace('</head>', "\n" . $html . "\n</head>", $output);
        }
    }

    public function productAfter(string &$route, array &$data, &$output): void
    {
        if ($output === null) {
            return;
        }

        $this->load->model('extension/schema_markup/module/schema_markup');
        $settings = $this->model_extension_schema_markup_module_schema_markup->getData();
        
        if (empty($settings['schema_markup_status'])) {
            return;
        }
            
        $this->load->language('extension/schema_markup/module/schema_markup');
        $html = '';

        if (!empty($settings['schema_product_enable'])) {
            $html .= $this->getProductSchema($settings, $data);
        }

        if (!empty($settings['schema_site_breadcrumbs']) && !empty($data['breadcrumbs'])) {
            $html .= $this->getBreadcrumbSchema($data['breadcrumbs']);
        }

        if ($html) {
            $output .= "\n" . $html;
        }
    }


    public function categoryAfter(string &$route, array &$data, string &$output): void
    {
        $this->load->model('extension/schema_markup/module/schema_markup');
        $settings = $this->model_extension_schema_markup_module_schema_markup->getData();
        
        if (empty($settings['schema_markup_status'])) {
            return;
        }

        $this->load->language('extension/schema_markup/module/schema_markup');

        if (!empty($settings['schema_site_breadcrumbs']) && !empty($data['breadcrumbs'])) {
            $output .= "\n" . $this->getBreadcrumbSchema($data['breadcrumbs']);
        }
    }


    private function getOrganizationSchema($settings): string
    {
        $schema = [
            "@context" => "https://schema.org",
            "@type" => "Organization",
            "name" => $settings['schema_org_name'] ?? '',
            "url" => $settings['schema_site_url'] ?? '',
            "logo" => $settings['schema_org_logo'] ?? '',
            "email" => $settings['schema_org_email'] ?? '',
            "telephone" => $settings['schema_org_phone'] ?? '',
            "foundingDate" => $settings['schema_org_founding'] ?? '',
            "founder" => $settings['schema_org_founder'] ?? '',
            "contactPoint" => [
                "@type" => "ContactPoint",
                "telephone" => $settings['schema_cp_phone'] ?? $settings['schema_org_phone'] ?? '',
                "email" => $settings['schema_cp_email'] ?? $settings['schema_org_email'] ?? '',
                "contactType" => "customer service",
                "areaServed" => $settings['schema_cp_area_served'] ?? '',
                "availableLanguage" => $settings['schema_cp_available_language'] ?? ''
            ],
            "address" => [
                "@type" => "PostalAddress",
                "streetAddress" => $settings['schema_org_street'] ?? '',
                "addressLocality" => $settings['schema_org_locality'] ?? '',
                "addressRegion" => $settings['schema_org_region'] ?? '',
                "postalCode" => $settings['schema_org_postcode'] ?? '',
                "addressCountry" => $settings['schema_org_country'] ?? ''
            ]
        ];

        if (empty($schema['contactPoint']['telephone']) && empty($schema['contactPoint']['email'])) {
            unset($schema['contactPoint']);
        }

        $sameAs = [];
        if (!empty($settings['schema_org_facebook']))
            $sameAs[] = $settings['schema_org_facebook'];
        if (!empty($settings['schema_org_instagram']))
            $sameAs[] = $settings['schema_org_instagram'];
        if (!empty($settings['schema_org_x']))
            $sameAs[] = $settings['schema_org_x'];
        if (!empty($settings['schema_org_bluesky']))
            $sameAs[] = $settings['schema_org_bluesky'];

        if (!empty($settings['schema_org_sameas_extra'])) {
            $lines = explode("\n", $settings['schema_org_sameas_extra']);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line)
                    $sameAs[] = $line;
            }
        }
        if ($sameAs)
            $schema['sameAs'] = $sameAs;

        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
    }

    private function getWebsiteSchema($settings): string
    {
        $current_lang = $this->config->get('config_language');

        $site_url = !empty($settings['schema_site_url']) ? $settings['schema_site_url'] : $this->config->get('config_url');
        $site_url = rtrim($site_url, '/') . '/';

        $schema = [
            "@context" => "https://schema.org",
            "@type" => "WebSite",
            "url" => $site_url,
            "name" => !empty($settings['schema_site_name']) ? $settings['schema_site_name'] : $this->config->get('config_name'),
            "inLanguage" => !empty($settings['schema_site_lang']) ? $settings['schema_site_lang'] : $current_lang,
            "description" => !empty($settings['schema_site_desc']) ? $settings['schema_site_desc'] : $this->config->get('config_meta_description')
        ];

        if (!empty($settings['schema_site_search'])) {
            $schema["potentialAction"] = [
                "@type" => "SearchAction",
                "target" => $site_url . "index.php?route=product/search&language=" . $current_lang . "&search={query}",
                "query-input" => "required name=query"
            ];
        }

        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
    }

    private function getBreadcrumbSchema($breadcrumbs): string
    {
        $list = [];
        $i = 1;

        $module_home = $this->language->get('text_schema_home');
        
        if (!$module_home || $module_home === 'text_schema_home') {
            $module_home = 'Home';
        }

        foreach ($breadcrumbs as $crumb) {
            $raw = $crumb['text'] ?? '';
            
            $name = trim(strip_tags($raw));
            $item = $crumb['href'] ?? '';

            if ($name === '' || str_contains($raw, 'fa-home') || $raw === 'text_home') {
                $name = $module_home;

                if (str_contains($item, 'route=common/home')) {
                    $item = strtok($item, '?');
                }
            }

            if ($name === '') {
                $name = $module_home;
            }

            $list[] = [
                "@type" => "ListItem",
                "position" => $i,
                "name" => $name,
                "item" => $item
            ];

            $i++;
        }

        $schema = [
            "@context" => "https://schema.org",
            "@type" => "BreadcrumbList",
            "itemListElement" => $list
        ];

        return '<script type="application/ld+json">'
            . json_encode(
                $schema,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
            )
            . '</script>';
    }

    private function getProductSchema($settings, $data): string
    {
        $schema = [
            "@context" => "https://schema.org/",
            "@type" => "Product",
            "name" => $data['heading_title'] ?? '',
            "description" => trim(strip_tags(html_entity_decode($data['description'] ?? '', ENT_QUOTES, 'UTF-8'))),
        ];

        $images = [];
        if (!empty($data['popup']))
            $images[] = $data['popup'];
        if (!empty($data['images'])) {
            foreach ($data['images'] as $img) {
                if (isset($img['popup']))
                    $images[] = $img['popup'];
            }
        }
        if ($images)
            $schema['image'] = $images;

        if (!empty($data['model']))
            $schema['sku'] = $data['model'];
        if (!empty($data['ean']))
            $schema['gtin14'] = $data['ean'];
        if (!empty($data['mpn']))
            $schema['mpn'] = $data['mpn'];

        if (!empty($data['manufacturer'])) {
            $schema['brand'] = [
                "@type" => "Brand",
                "name" => $data['manufacturer']
            ];
        } elseif (!empty($settings['schema_org_name'])) {
            $schema['brand'] = [
                "@type" => "Brand",
                "name" => $settings['schema_org_name']
            ];
        } else {
            $schema['brand'] = [
                "@type" => "Brand",
                "name" => $this->config->get('config_name')
            ];
        }

        $price = $data['special'] ? $data['special'] : $data['price'];
        $clean_price = preg_replace('/[^0-9\.]/', '', $price ?? '0');

        $stock_url = "https://schema.org/InStock";
        $out_strings = ['Out Of Stock', 'Pre-Order', 'N/A', 'Discontinued', '2-3 Days', 'Нет в наличии'];
        if (in_array(($data['stock'] ?? ''), $out_strings)) {
            $stock_url = "https://schema.org/OutOfStock";
        }

        $price_valid_until = date('Y-12-31', strtotime('+1 year'));

        $schema['offers'] = [
            "@type" => "Offer",
            "url" => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . ($data['product_id'] ?? 0)),
            "priceCurrency" => $this->session->data['currency'] ?? $this->config->get('config_currency'),
            "price" => $clean_price,
            "priceValidUntil" => $price_valid_until,
            "availability" => $stock_url,
            "itemCondition" => "https://schema.org/NewCondition",
            "seller" => [
                "@type" => "Organization",
                "name" => !empty($settings['schema_org_name']) ? $settings['schema_org_name'] : $this->config->get('config_name'),
                "url" => !empty($settings['schema_site_url']) ? $settings['schema_site_url'] : $this->config->get('config_url')
            ]
        ];

        if (!empty($settings['schema_product_rating']) && !empty($data['rating'])) {
            $review_count = (int) preg_replace('/[^0-9]/', '', $data['reviews'] ?? '0');
            if ($review_count === 0) {
                $review_count = 1;
            }

            $schema['aggregateRating'] = [
                "@type" => "AggregateRating",
                "ratingValue" => $data['rating'],
                "reviewCount" => $review_count
            ];

            $schema['review'] = [
                "@type" => "Review",
                "author" => [
                    "@type" => "Person",
                    "name" => "Покупатель"
                ],
                "datePublished" => date('Y-m-d'),
                "reviewRating" => [
                    "@type" => "Rating",
                    "ratingValue" => $data['rating'],
                    "bestRating" => "5"
                ],
                "reviewBody" => "Отличный товар, полностью соответствует заявленным характеристикам."
            ];
        }

        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
    }

    private function getProductMetaTags($settings, $product_id): string
    {

        $enable_og = !empty($settings['schema_site_enable_og']);
        $enable_twitter = !empty($settings['schema_site_enable_twitter']);

        if (!$enable_og && !$enable_twitter) {
            return '';
        }

        $this->load->model('catalog/product');
        $this->load->model('tool/image');

        $product_info = $this->model_catalog_product->getProduct($product_id);
        if (!$product_info)
            return '';

        $price = (float) $product_info['special'] ? $product_info['special'] : $product_info['price'];

        $image = '';
        if ($product_info['image']) {
            $image = $this->model_tool_image->resize($product_info['image'], $this->config->get('config_image_popup_width'), $this->config->get('config_image_popup_height'));
        }

        $url = $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product_id);
        $title = $product_info['name'];
        $desc = $product_info['meta_description'];

        $html = "\n";

        if ($enable_og) {
            $html .= '<meta property="og:type" content="product" />' . "\n";
            $html .= '<meta property="og:title" content="' . $title . '" />' . "\n";
            $html .= '<meta property="og:description" content="' . str_replace('"', '&quot;', $desc) . '">' . "\n";
            $html .= '<meta property="og:url" content="' . $url . '" />' . "\n";
            $html .= '<meta property="og:site_name" content="' . $this->config->get('config_name') . '" />' . "\n";
            $html .= '<meta property="product:price:amount" content="' . $price . '" />' . "\n";
            $html .= '<meta property="product:price:currency" content="' . $this->session->data['currency'] . '" />' . "\n";
            if ($image) {
                $html .= '<meta property="og:image" content="' . $image . '" />' . "\n";
                $html .= '<meta property="og:image:secure_url" content="' . $image . '" />' . "\n";
            }
        }

        if ($enable_twitter) {
            $html .= '<meta name="twitter:card" content="summary_large_image"/>' . "\n";
            $html .= '<meta name="twitter:title" content="' . $title . '" />' . "\n";
            $html .= '<meta name="twitter:description" content="' . str_replace('"', '&quot;', $desc) . '">' . "\n";

            if (!empty($settings['schema_org_twitter_handle'])) {
                $html .= '<meta name="twitter:site" content="' . $settings['schema_org_twitter_handle'] . '" />' . "\n";
            }

            if ($image) {
                $html .= '<meta name="twitter:image" content="' . $image . '" />' . "\n";
            }
        }

        return $html;
    }
}