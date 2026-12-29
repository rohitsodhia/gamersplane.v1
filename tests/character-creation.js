// Run with node --test tests/character-creation.js
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync(require.resolve('../javascript/characters/my.js'), 'utf8');
const systems = { systems: [{ id: 'custom', name: 'Custom', has_char_sheet: true }] };

async function setup(get = async () => systems) {
    const scope = { $emit() {}, $watch() {} };
    const window = { location: {} };
    const characters = { getMy: async () => ({ characters: [] }) };
    let controller;
    vm.runInNewContext(source, {
        app: { controller(name, dependencies) { controller = dependencies.pop(); } },
        angular: { noop() {} },
        copyObject: value => ({ ...value }),
        decodeHTML: value => value,
        window
    });
    controller(scope, null, null, null, null, { load: async () => {} }, characters, { get });
    await new Promise(resolve => setImmediate(resolve));
    return { scope, characters, window };
}

test('empty, missing and rejected systems requests allow retry', async () => {
    for (const response of [null, {}, { systems: [] }, { systems: [{ has_char_sheet: false }] }, new Error()]) {
        let first = true;
        const { scope } = await setup(async () => {
            if (!first) return systems;
            first = false;
            if (response instanceof Error) throw response;
            return response;
        });
        assert.equal(scope.loadingSystems, false);
        assert.equal(scope.systems.length, 0);
        scope.newChar.label = 'Mage';
        scope.createChar();
        await scope.loadSystems();
        assert.equal(scope.systems.length, 1);
        assert.equal(scope.newChar.label, 'Mage');
    }
});

test('blank labels and cleared or unmatched selections cannot submit a stale ID', async () => {
    const { scope } = await setup();
    scope.newChar.label = '   ';
    scope.createChar();
    assert.match(scope.createError, /label/);
    scope.newChar.label = 'Mage';
    for (const text of ['', 'Unknown']) {
        scope.setSystem('Custom', 'custom');
        scope.setSystem(text, 'custom');
        scope.createChar();
        assert.match(scope.createError, /system/);
    }
});

test('failed submissions preserve inputs and a successful retry submits once', async () => {
    const { scope, characters, window } = await setup();
    scope.newChar.label = 'Mage';
    scope.setSystem('Custom', 'custom');
    for (const [submit, message] of [
        [async () => ({ errors: ['invalidLabel'] }), /label/],
        [async () => ({ errors: ['invalidSystem'] }), /system/],
        [async () => { throw new Error('offline'); }, /Check My Characters/],
        [async () => null, /Check My Characters/]
    ]) {
        characters.new = submit;
        await scope.createChar();
        assert.equal(scope.creating, false);
        assert.match(scope.createError, message);
        assert.equal(scope.newChar.label, 'Mage');
        assert.equal(scope.newChar.system, 'custom');
        assert.equal(window.location.href, undefined);
    }
    let calls = 0;
    characters.new = async () => {
        calls++;
        return { success: true, system: 'custom', characterID: 42 };
    };
    await Promise.all([scope.createChar(), scope.createChar()]);
    assert.equal(calls, 1);
    assert.equal(window.location.href, '/characters/custom/42/edit/');
});
