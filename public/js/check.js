function chekuncheck(source, form) {
    for (const element of form.elements) {
        element.checked = source.checked;
    }
}
