const fs = require('fs');
const vm = require('vm');
const assert = require('assert/strict');
const source = fs.readFileSync(__dirname + '/../assets/js/layout-editor.js', 'utf8');
const elements = {};
const element = id => elements[id] ??= { value: '', textContent: '' };
let points = [];
let resets = 0;
const context = vm.createContext({
    document: { getElementById: element },
    resetLayoutEstimate() { resets++; points = []; },
    acceptRoomPoints(value) { points = value; }
});
vm.runInContext(fs.readFileSync(__dirname + '/../assets/js/room-geometry.js', 'utf8'), context);
vm.runInContext(source.slice(source.indexOf('function isSimpleRoomMode()')), context);
element('roomInputMode').value = 'simple';
element('simpleLength').value = '5';
element('simpleWidth').value = '8';
assert.equal(vm.runInContext('prepareSimpleRoom()', context), true);
context.points = points;
assert.equal(vm.runInContext('RoomGeometry.area(points)', context), 40);
assert.equal(vm.runInContext('RoomGeometry.perimeter(points)', context), 26);
assert.equal(element('confirmScale').checked, true);
for (const bad of ['', '0', '-5', 'Infinity', '10001']) {
    element('simpleLength').value = bad;
    assert.equal(vm.runInContext('prepareSimpleRoom()', context), false);
}
assert.equal(resets, 1);
element('simpleLength').value = '2.5';
element('simpleWidth').value = '3.2';
assert.equal(vm.runInContext('prepareSimpleRoom()', context), true);
context.points = points;
assert.equal(vm.runInContext('RoomGeometry.area(points)', context), 8);
element('roomInputMode').value = 'image';
vm.runInContext('changeRoomInputMode()', context);
assert.equal(element('simpleRoomInputs').hidden, true);
assert.equal(element('imageRoomInputs').hidden, false);
console.log('Ukuran langsung: luas, keliling, desimal, validasi, dan pergantian mode lulus.');
