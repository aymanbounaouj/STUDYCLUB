const {defineConfig}=require('@playwright/test');
const engine=process.env.STUDYCLUB_BROWSER_ENGINE||(process.env.CI?'chromium':'edge');
if(!['edge','chromium','firefox','webkit'].includes(engine))throw Error('Unsupported browser engine');
module.exports=defineConfig({testDir:'./tests/browser',workers:1,retries:0,reporter:'list',projects:[{name:engine,use:{browserName:engine==='edge'?'chromium':engine,...(engine==='edge'?{channel:'msedge'}:{})}}],use:{baseURL:process.env.STUDYCLUB_BASE_URL||'http://localhost/STUDYCLUB',headless:true,trace:'off',screenshot:'off',video:'off'},timeout:30000});
