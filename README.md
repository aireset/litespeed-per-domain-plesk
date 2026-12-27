# LiteSpeed por domínio

O resumo mostra o estado local do proxy por domínio. O administrador principal pode filtrar nos cartões, buscar e copiar os nomes que aparecem na tela. Os sites ativos aparecem por padrão. Use **Todos os sites** ou **Somente inativos** para consultar os demais.

A situação se baseia na diretiva local de proxy esperada para o LiteSpeed. **Não verificado** indica uma configuração indisponível. A consulta não testa o tráfego real. A rota antiga de alternância exibe apenas a situação do site em sessão e não grava arquivos. Esta versão não habilita alterações de configuração do servidor.

Para testar, use `php tests/check.php` e `node tests/browser.mjs` com Chromium e Playwright disponíveis. Os testes usam pastas temporárias, um SDK fictício e uma página sem rede.
