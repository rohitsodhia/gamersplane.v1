const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

const source = fs.readFileSync('javascript/gamersplane.functions.js', 'utf8');
const start = source.indexOf('function proxyImgurImageUrl(');
const end = source.indexOf('// load custom game logo and apply styles', start);
assert(start >= 0 && end > start);
const context = { URL, IMGUR_PROXY_ENABLED: true };
vm.runInNewContext(source.slice(start, end), context);

const url = 'https://i.imgur.com/a.png?x=1&y=2';
const proxied = 'https://proxy.duckduckgo.com/iu/?u=' + encodeURIComponent(url);
assert.strictEqual(context.proxyImgurImageUrl(url), proxied);
assert.strictEqual(context.proxyImgurImageUrl('https://i.imgur.com:443/a.png'), 'https://i.imgur.com:443/a.png');
assert.strictEqual(context.proxyImgurImageUrl('https://i.imgur.com.evil.test/a.png'), 'https://i.imgur.com.evil.test/a.png');
const html = '<p>Keep https://i.imgur.com/a.png</p><img alt="test" src="https://i.imgur.com/a.png?x=1&amp;y=2">';
assert.strictEqual(context.proxyImgurImagesInHtml(html), '<p>Keep https://i.imgur.com/a.png</p><img alt="test" src="' + proxied + '">');
context.IMGUR_PROXY_ENABLED = false;
assert.strictEqual(context.proxyImgurImagesInHtml(html), html);

context.IMGUR_PROXY_ENABLED = true;
let controller;
context.controllers = { controller: (name, callback) => { controller = callback; } };
context.getPathElements = () => ['pms', 'view', '123'];
context.convertTZ = value => value;
context.APIV2_HOST = '';
context.API_HOST = '';
context.window = { location: {} };
context.$ = () => ({ markItUp: () => {} });
context.$.urlParam = () => null;
context.mySettings = {};
const response = () => ({
    pm: {
        id: 123,
        title: 'Example',
        sender: { username: 'Fake user' },
        datestamp: 'date',
        message: html,
        history: [{ datestamp: 'date', message: html }],
    },
});
const http = { get: () => ({ success: callback => { callback(response()); return { error: () => {} }; } }) };
vm.runInNewContext(fs.readFileSync('javascript/pms/view.js', 'utf8'), context);
const view = {};
controller(view, {}, http, {}, () => {});
assert(view.message.includes(proxied));
assert(view.history[0].message.includes(proxied));

context.getPathElements = () => ['pms', 'reply', '123'];
vm.runInNewContext(fs.readFileSync('javascript/pms/send.js', 'utf8'), context);
const reply = {};
controller(reply, {}, http, () => () => {});
assert(reply.history[0].message.includes(proxied));
console.log('Imgur proxy JavaScript cases passed.');
