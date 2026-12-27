<?php
class Modules_ToggleLitespeed_Hooks_DomainSettings extends pm_Hook_DomainSettings
{
    public function getForm(pm_Domain $domain)
    {
        $form = new pm_Form_Simple();
        $status = $domain->hasHosting() ? Modules_ToggleLitespeed_Toggle::forDomain($domain) : null;
        $form->addElement('note', 'litespeed_status', [
            'label' => 'LiteSpeed',
            'value' => null === $status ? 'Não verificado' : ($status ? 'Ativado' : 'Desativado'),
        ]);
        return $form;
    }

    public function process(pm_Domain $domain, pm_Form_Simple $form)
    {
        // Resumo de leitura. O formulário não controla alterações de hospedagem.
    }
}
