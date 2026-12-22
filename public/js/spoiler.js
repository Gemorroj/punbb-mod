function spoiler(node) {
    if (!node) {
        return;
    }

    if (typeof punSlideToggle === 'function') {
        punSlideToggle(node, 200);
    } else {
        const hidden = window.getComputedStyle(node).display === 'none';
        node.style.display = hidden ? 'block' : 'none';
    }
}
