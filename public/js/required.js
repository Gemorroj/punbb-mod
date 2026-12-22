function process_form(form) {
    for (const element of form.elements) {
        if (!element.name || !element.name.startsWith('req_')) {
            continue;
        }

        const type = element.type;
        if ((type === 'text' || type === 'textarea' || type === 'password' || type === 'file') && element.value === '') {
            const field = window.reqFormLang ? window.reqFormLang[element.name] : element.name;
            window.alert('"' + field + '" - ' + (window.reqField || ''));
            element.focus();
            return false;
        }
    }

    return true;
}
