const welcome = document.querySelector('.welcome');
const view = welcome.querySelector('.welcome-view');
const scene = view.querySelector('img');
const controls = document.querySelector('#welcome-controls');
const walkButton = document.querySelector('#enter-welcome');
const counter = document.querySelector('#welcome-counter');
const room = document.querySelector('#entry-room');
const closeButton = document.querySelector('#close-welcome');
const frame = room.querySelector('iframe');

const keys = new Set();
const walkKeys = ['w', 'a', 's', 'd', 'arrowup', 'arrowdown', 'arrowleft', 'arrowright'];
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
let distanceWalked = 0;
let sideways = 0;
let followingCounter = false;
let frameRequest = 0;
let previousTime = 0;

function drawReception() {
    const width = view.clientWidth;
    const height = view.clientHeight;
    const originalWidth = Number(scene.getAttribute('width'));
    const originalHeight = Number(scene.getAttribute('height'));
    const cover = Math.max(width / originalWidth, height / originalHeight);
    const imageWidth = originalWidth * cover;
    const imageHeight = originalHeight * cover;
    const align = parseFloat(getComputedStyle(view).getPropertyValue('--image-align')) / 100;
    // Coordinates of the receptionist in the uncropped illustration.
    const x = imageWidth * .434 + (width - imageWidth) * align;
    const y = imageHeight * .54 + (height - imageHeight) * .5;
    const zoom = reducedMotion.matches ? 1 : 1 + .29 * distanceWalked + .09 * Math.abs(sideways);
    const shift = reducedMotion.matches ? 0 : -sideways * width * .031;
    welcome.style.setProperty('--counter-x', x + 'px');
    welcome.style.setProperty('--counter-y', y + 'px');
    welcome.style.setProperty('--walk-zoom', zoom);
    welcome.style.setProperty('--look-x', shift + 'px');
}

function openAccess() {
    followingCounter = false;
    keys.clear();
    controls.hidden = counter.hidden = true;
    room.hidden = false;
    if (!frame.hasAttribute('src')) frame.src = frame.dataset.src;
    closeButton.focus();
}

function closeAccess() {
    room.hidden = true;
    distanceWalked = .75;
    controls.hidden = counter.hidden = false;
    drawReception();
    walkButton.focus();
}

function tick(now) {
    frameRequest = 0;
    const dt = previousTime ? Math.min((now - previousTime) / 1000, .06) : 0;
    previousTime = now;
    const forward = keys.has('w') || keys.has('arrowup');
    const back = keys.has('s') || keys.has('arrowdown');
    const right = keys.has('d') || keys.has('arrowright');
    const left = keys.has('a') || keys.has('arrowleft');
    const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

    distanceWalked = clamp(distanceWalked + dt * .63 * (followingCounter ? 1 : Number(forward) - Number(back)), 0, 1);
    sideways = followingCounter
        ? Math.sign(sideways) * Math.max(0, Math.abs(sideways) - dt * 2)
        : clamp(sideways + dt * 1.2 * (Number(right) - Number(left)), -1, 1);
    drawReception();

    if (distanceWalked >= 1 && Math.abs(sideways) < .55) {
        previousTime = 0;
        openAccess();
    } else if (keys.size || followingCounter) {
        frameRequest = requestAnimationFrame(tick);
    } else {
        previousTime = 0;
    }
}

function startWalking() {
    if (!frameRequest) frameRequest = requestAnimationFrame(tick);
}

function walkToCounter() {
    followingCounter = true;
    startWalking();
}

function handleEscape(event) {
    if (event.key === 'Escape' && !room.hidden && !event.defaultPrevented) closeAccess();
}

document.addEventListener('keydown', event => {
    handleEscape(event);
    const key = event.key.toLowerCase();
    if (!room.hidden || event.ctrlKey || event.metaKey || event.altKey || !walkKeys.includes(key)) return;
    event.preventDefault();
    followingCounter = false;
    keys.add(key);
    startWalking();
});
document.addEventListener('keyup', event => keys.delete(event.key.toLowerCase()));
window.addEventListener('blur', () => keys.clear());
walkButton.addEventListener('click', walkToCounter);
counter.addEventListener('click', walkToCounter);
closeButton.addEventListener('click', closeAccess);
frame.addEventListener('load', () => {
    try {
        frame.contentDocument?.addEventListener('keydown', handleEscape);
    } catch (error) {
        if (error.name !== 'SecurityError') throw error;
    }
});
new ResizeObserver(drawReception).observe(view);
controls.hidden = counter.hidden = false;
