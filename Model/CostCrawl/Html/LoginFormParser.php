<?php

/**
 * Copyright © Falcon Media All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace FalconMedia\SupplierInventory\Model\CostCrawl\Html;

use DOMElement;

/**
 * Reads the Magento customer login form: post URL, hidden inputs, form key and whether a captcha is required.
 */
class LoginFormParser
{
    /** @var HtmlLoader */
    private $htmlLoader;

    /**
     * @param HtmlLoader $htmlLoader
     */
    public function __construct(HtmlLoader $htmlLoader)
    {
        $this->htmlLoader = $htmlLoader;
    }

    /**
     * Parse the login page, or return null when it has no login form.
     *
     * @param string $html
     *
     * @return array|null Keys: action, form_key, hidden (string[] keyed by input name), captcha (bool)
     */
    public function parse(string $html): ?array
    {
        $xpath = $this->htmlLoader->load($html);
        $forms = $xpath->query("//form[.//input[@name='login[username]'] and .//input[@name='login[password]']]");
        if ($forms === false || $forms->length === 0) {
            return null;
        }
        /** @var DOMElement $form */
        $form = $forms->item(0);
        $formKey = $xpath->query(".//input[@name='form_key']", $form);
        // Magento renders this input only when the captcha is required for the login form.
        $captcha = $xpath->query(
            ".//input[starts-with(@name, 'captcha[')] | .//*[" . $this->htmlLoader->hasClass('g-recaptcha')
            . "] | .//*[contains(@id, 'recaptcha')]",
            $form
        );

        $hidden = [];
        foreach ($xpath->query(".//input[@type='hidden' and @name]", $form) ?: [] as $input) {
            $hidden[$input->getAttribute('name')] = $input->getAttribute('value');
        }

        return [
            'action' => trim($form->getAttribute('action')),
            'hidden' => $hidden,
            'form_key' => $formKey !== false && $formKey->length > 0
                ? trim($formKey->item(0)->getAttribute('value'))
                : '',
            'captcha' => $captcha !== false && $captcha->length > 0,
        ];
    }
}
