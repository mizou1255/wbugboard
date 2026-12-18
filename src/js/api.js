/**
 * Données transmises par PHP (WBugBoard_UI::data). Le plugin « WBugBoard
 * Licences » a sa propre variable (WBBL) : sinon, sur sa page, la configuration
 * du widget PRO, chargé lui aussi, remplacerait la sienne.
 */
export const config = window[import.meta.env.WBBD_GLOBAL || "WBBD"];

/** Texte traduit ; `{nom}` est remplacé par la valeur correspondante. */
export function t(key, values = {}) {
  return (config.t[key] ?? key).replace(/\{(\w+)\}/g, (match, name) => values[name] ?? match);
}

/**
 * Appel à l'API REST du plugin. L'URL de base vient de WordPress : elle reste
 * correcte dans un sous-dossier ou sans permaliens (?rest_route=...).
 */
async function request(path, { method = "GET", query = {}, body } = {}) {
  const url = new URL(config.root + path, location.href);
  if (config.root.includes("rest_route=")) {
    url.searchParams.set("rest_route", new URL(config.root, location.href).searchParams.get("rest_route") + path);
  }
  for (const [key, value] of Object.entries(query)) {
    if (value !== "" && value !== null && value !== undefined && value !== false) {
      url.searchParams.set(key, value === true ? "1" : value);
    }
  }

  const headers = { "X-WP-Nonce": config.nonce };
  const isJson = body && !(body instanceof FormData);
  if (isJson) headers["Content-Type"] = "application/json";

  const response = await fetch(url, { method, headers, body: isJson ? JSON.stringify(body) : body }).catch(() => {
    throw new Error(t("error_network"));
  });
  if (!response.ok) {
    const data = await response.json().catch(() => null);
    throw new Error(data?.code === "rest_cookie_invalid_nonce" ? t("error_session") : data?.message || t("error_server", { code: response.status }));
  }
  return response;
}

export const api = async (path, options) => (await request(path, options)).json();

export const download = async (path, options) => (await request(path, options)).blob();

export function toFormData(values) {
  const form = new FormData();
  for (const [key, value] of Object.entries(values)) {
    if (value !== null && value !== undefined && value !== "") {
      form.append(key, value);
    }
  }
  return form;
}
