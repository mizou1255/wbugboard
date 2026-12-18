/** Sélecteur CSS court et stable d'un élément. */
export function selectorFor(element) {
  const { body } = element.ownerDocument;
  const parts = [];
  for (let node = element; node; node = node.parentElement) {
    if (node === body) {
      parts.unshift("body");
      break;
    }
    // Un identifiant avec un long nombre est souvent généré à chaque affichage.
    const id = node.id && !/\d{4,}/.test(node.id) ? `#${CSS.escape(node.id)}` : "";
    if (id && element.ownerDocument.querySelectorAll(id).length === 1) {
      parts.unshift(id);
      break;
    }
    const tag = CSS.escape(node.localName);
    const twins = [...(node.parentElement?.children ?? [])].filter((child) => child.localName === node.localName);
    parts.unshift(twins.length > 1 ? `${tag}:nth-of-type(${twins.indexOf(node) + 1})` : tag);
  }
  return parts.join(" > ");
}

export function elementOf(pin) {
  try {
    return document.querySelector(pin.selector);
  } catch {
    return null; // Sélecteur invalide : l'épingle n'est pas affichée.
  }
}

/** Position d'une épingle dans la fenêtre, ou null si l'élément n'est plus visible. */
export function locate(pin) {
  const element = elementOf(pin);
  const box = element?.getBoundingClientRect();
  if (!box || (!box.width && !box.height)) return null;
  return { x: box.left + box.width * pin.x, y: box.top + box.height * pin.y };
}
