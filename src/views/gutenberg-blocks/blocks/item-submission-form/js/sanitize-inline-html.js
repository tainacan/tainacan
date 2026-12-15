const MAX_INLINE_HTML_DEPTH = 32;

/**
 * Keep the links, emphasis and images used by the terms checkbox and drop the rest.
 *
 * The message arrives from a data attribute. The browser has already decoded
 * entities, and the form used to assign that string to innerHTML, so a value
 * such as "<img onerror>" ran as script. Rebuild the tree with an allow-list
 * instead of reinserting the original string.
 *
 * A failure, including a message nested deeper than the walker allows,
 * returns an empty string so the form still renders.
 *
 * @param {string} input
 * @return {string}
 */
export function sanitizeInlineHtml( input ) {
    if ( input === undefined || input === null || input === '' ) {
        return '';
    }

    const allowedTags = {
        A: true,
        STRONG: true,
        EM: true,
        B: true,
        I: true,
        BR: true,
        S: true,
        U: true,
        CODE: true,
        MARK: true,
        SUB: true,
        SUP: true,
        SPAN: true,
        P: true,
        KBD: true,
        IMG: true
    };

    try {
        const doc = new DOMParser().parseFromString( decodeHtmlEntities( String( input ) ), 'text/html' );
        const clean = doc.createElement( 'div' );
        appendSanitized( doc.body, clean, allowedTags, 0 );
        return clean.innerHTML;
    } catch {
        return '';
    }
}

/**
 * Turn character references into characters without parsing the string as HTML.
 * One pass is not enough: `&amp;lt;` becomes `&lt;` and would still be a tag
 * after the browser's attribute decode.
 *
 * @param {string} value
 * @return {string}
 */
function decodeHtmlEntities( value ) {
    const named = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'" };
    let current = value;

    for ( let pass = 0; pass < 50; pass++ ) {
        const next = current.replace( /&(#x?[0-9a-fA-F]+|[a-zA-Z]+);/g, function ( entity, body ) {
            if ( body.charAt( 0 ) === '#' ) {
                const code = body.charAt( 1 ) === 'x' || body.charAt( 1 ) === 'X'
                    ? parseInt( body.slice( 2 ), 16 )
                    : parseInt( body.slice( 1 ), 10 );
                if ( ! Number.isFinite( code ) || code < 0 || code > 0x10FFFF ) {
                    return entity;
                }
                return String.fromCodePoint( code );
            }
            const lower = body.toLowerCase();
            return Object.prototype.hasOwnProperty.call( named, lower ) ? named[ lower ] : entity;
        } );
        if ( next === current ) {
            return current;
        }
        current = next;
    }

    return current;
}

/**
 * @param {Node} source
 * @param {HTMLElement} target
 * @param {Record<string, boolean>} allowedTags
 * @param {number} depth
 */
function appendSanitized( source, target, allowedTags, depth ) {
    if ( depth > MAX_INLINE_HTML_DEPTH ) {
        throw new Error( 'Item submission HTML is nested too deeply.' );
    }

    const children = source.childNodes;
    for ( let index = 0; index < children.length; index++ ) {
        const node = children[ index ];

        if ( node.nodeType === Node.TEXT_NODE ) {
            target.appendChild( node.ownerDocument.createTextNode( node.textContent ) );
            continue;
        }

        if ( node.nodeType !== Node.ELEMENT_NODE ) {
            continue;
        }

        if ( ! allowedTags[ node.tagName ] ) {
            appendSanitized( node, target, allowedTags, depth + 1 );
            continue;
        }

        const element = node.ownerDocument.createElement( node.tagName.toLowerCase() );
        if ( node.tagName === 'A' ) {
            const href = safeLinkHref( node.getAttribute( 'href' ) );
            if ( href ) {
                element.setAttribute( 'href', href );
            }
        }
        if ( node.tagName === 'IMG' ) {
            const src = safeResourceUrl( node.getAttribute( 'src' ) );
            if ( ! src ) {
                appendSanitized( node, target, allowedTags, depth + 1 );
                continue;
            }
            element.setAttribute( 'src', src );
            const alt = node.getAttribute( 'alt' );
            if ( typeof alt === 'string' ) {
                element.setAttribute( 'alt', alt.replace( /[<>"']/g, '' ) );
            }
        }
        appendSanitized( node, element, allowedTags, depth + 1 );
        target.appendChild( element );
    }
}

/**
 * http(s) and same-document relative URLs. Image sources cannot be mailto.
 *
 * @param {string|null} value
 * @return {string}
 */
function safeResourceUrl( value ) {
    const url = safeLinkHref( value );
    if ( url.toLowerCase().indexOf( 'mailto:' ) === 0 ) {
        return '';
    }
    return url;
}

/**
 * http(s), mailto, and same-document relative URLs. Nothing else can be an href.
 *
 * @param {string|null} value
 * @return {string}
 */
function safeLinkHref( value ) {
    if ( typeof value !== 'string' ) {
        return '';
    }

    // Control chars (U+0000–U+001F, U+007F) and whitespace are stripped on
    // purpose: browsers ignore them in URLs, so "java\u0000script:" would
    // otherwise slip past the scheme check below.
    const trimmed = Array.from( value )
        .filter( ( char ) => {
            const code = char.charCodeAt( 0 );
            return code > 0x1f && code !== 0x7f && ! /\s/.test( char );
        } )
        .join( '' );
    if ( trimmed === '' || /[<>"'`]/.test( trimmed ) ) {
        return '';
    }

    if ( /^[a-zA-Z][a-zA-Z0-9+.-]*:/.test( trimmed ) ) {
        try {
            const url = new URL( trimmed );
            const protocol = url.protocol.toLowerCase();
            if ( protocol === 'http:' || protocol === 'https:' || protocol === 'mailto:' ) {
                return url.href;
            }
        } catch {
            return '';
        }
        return '';
    }

    if ( trimmed.indexOf( ':' ) !== -1 || trimmed.indexOf( '\\' ) !== -1 ) {
        return '';
    }
    if ( trimmed.charAt( 0 ) === '/' && trimmed.charAt( 1 ) === '/' ) {
        return '';
    }
    if (
        trimmed.charAt( 0 ) === '/' ||
        trimmed.charAt( 0 ) === '#' ||
        trimmed.charAt( 0 ) === '?' ||
        /^[A-Za-z0-9.]/.test( trimmed )
    ) {
        return trimmed;
    }

    return '';
}
