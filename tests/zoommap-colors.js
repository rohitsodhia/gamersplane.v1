const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

const context = {jQuery: {fn: {}}, $: () => {}, L: {divIcon: options => options}};
vm.runInNewContext(fs.readFileSync('javascript/zoommap.js', 'utf8'), context);
const pin = context.zoomMapMarkerIcon;
const presets = ['red', 'green', 'blue', 'amber', 'yellow', 'white', 'purple'];
const fills = presets.map(name => {
    const icon = pin(name);
    assert.deepStrictEqual(Array.from(icon.iconAnchor), [12, 41]);
    assert.deepStrictEqual(Array.from(icon.popupAnchor), [1, -34]);
    assert.strictEqual(pin(' ' + name.toUpperCase() + ' ').html, icon.html);
    return icon.html.match(/fill="(#[0-9a-f]{6})"/)[1];
});
assert.strictEqual(new Set(fills).size, presets.length);
assert.strictEqual(pin('white').html, pin('#FFFFFF').html);
assert(pin('#AbC').html.includes('fill="#abc"'));
assert(pin('#7C3AED').html.includes('fill="#7c3aed"'));
for (const value of [undefined, '', 'constructor', 'unknown', 'red extra', '#1234', '#00000000', '#fff" style="', 'url(test)']) {
    assert.strictEqual(pin(value), null, 'Expected default marker for ' + value);
}
console.log('Zoom Map color checks passed.');
