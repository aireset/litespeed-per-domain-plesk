import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import assert from 'node:assert/strict';
const { chromium } = await import(process.env.PLAYWRIGHT_PATH || 'playwright');
const browser = await chromium.launch({headless:true});
try {
  const page = await browser.newPage();
  const errors = [];
  page.setDefaultTimeout(3000);
  page.on('pageerror', e => errors.push(e.message));
  page.on('request', r => errors.push(r.method()));
  const html = execFileSync('php',['tests/check.php','--html'],{encoding:'utf8'});
  await page.setContent(html.replace(/<link[^>]+>|<script[^>]+><\/script>/g,''));
  await page.addStyleTag({ content:readFileSync('htdocs/css/status.css','utf8') });
  await page.evaluate(()=>Object.defineProperty(navigator,'clipboard',{value:{writeText(text) { window.testCopy=text; }}}));
  await page.addScriptTag({ content:readFileSync('htdocs/status.js','utf8') });
  const rows = page.locator('tbody tr:visible');
  const choose = key => page.locator('[data-filter="'+key+'"]');
  for(const width of [1240,768,390,320]) {
    await page.setViewportSize({width,height:900});
    assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
    assert.equal(await rows.count(),4);
    await choose('on').press('Enter');
    assert.equal(await rows.count(),1);
    await page.locator('[data-copy]').click();
    assert.equal(await page.evaluate(()=>window.testCopy),'azul.test');
    await choose('off').click();
    assert.equal(await rows.first().locator('span').innerText(),'verde.test');
    await choose('off').press('Space');
    await page.getByRole('combobox').selectOption('inactive');
    assert.equal(await rows.count(),1);
    await page.getByRole('searchbox').fill('zzzz');
    assert.equal(await rows.count(),0);
    assert.equal(await page.locator('[data-copy]').isDisabled(),true);
    await page.getByRole('searchbox').fill('');
    await page.getByRole('combobox').selectOption('active');
  }
  assert.deepEqual(errors,[]);
  console.log('Quatro larguras, teclado, cartões, busca, inativos e cópia local sem rede OK.');
} finally { await browser.close(); }
