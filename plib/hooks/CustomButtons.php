<?php
class Modules_ToggleLitespeed_CustomButtons extends pm_Hook_CustomButtons
{
    public function getButtons(): array
    {
        $domain = pm_Session::getCurrentDomain();
        if (!$domain instanceof pm_Domain || !$domain->hasHosting()) {
            return [];
        }
        $link = [
            'title' => 'Consultar LiteSpeed',
            'description' => 'Consultar a configuração do proxy deste site.',
            'icon' => pm_Context::getBaseUrl() . 'images/litespeed-icon.svg',
            'link' => pm_Context::getBaseUrl() . 'domain.php?id=' . (int) $domain->getId(),
            'contextParams' => true,
        ];

        return [
            ['place' => self::PLACE_COMMON] + $link,
            [
                'place' => self::PLACE_DOMAIN_PROPERTIES_DYNAMIC,
                'section' => self::SECTION_DOMAIN_PROPS_DYNAMIC_DEV_TOOLS,
            ] + $link,
        ];
    }
}
