/*
 * App Utils
 */

/** Scape '\n' a '<br/>' */
function ln2br(text){
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; }).replace(/\n/g, '<br>');
}