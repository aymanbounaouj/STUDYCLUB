const {test,expect}=require('@playwright/test');
const fs=require('node:fs');const cp=require('node:child_process');
const axe=fs.readFileSync(require.resolve('axe-core/axe.min.js'),'utf8');
const php=process.env.STUDYCLUB_PHP||'php';
async function accessibility(page){await page.evaluate(axe);expect(await page.evaluate(async()=>(await axe.run(document,{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21aa','wcag22aa']}})).violations.map(v=>v.id))).toEqual([]);}

for(const locale of ['fr','en','ar'])test('prepared account forms accessibility '+locale,async({page})=>{await page.setViewportSize({width:320,height:900});for(const mode of ['create','manage']){const html=cp.execFileSync(php,['tests/browser/account-forms.php',locale,mode],{encoding:'utf8',stdio:['ignore','pipe','pipe']});await page.setContent(html);await expect(page.locator('html')).toHaveAttribute('lang',locale);await expect(page.locator('html')).toHaveAttribute('dir',locale==='ar'?'rtl':'ltr');expect(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1)).toBe(true);await expect(page.locator('[aria-invalid=true]')).toHaveCount(1);for(const password of await page.locator('input[type=password]').all())await expect(password).toHaveValue('');await accessibility(page);}});
