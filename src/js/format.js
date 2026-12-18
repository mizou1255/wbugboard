import { config, t } from "@/js/api";

export const STATUSES = ["new", "in_progress", "waiting", "resolved", "closed"];

export const MODES = ["desktop", "tablet", "mobile", "backend"];

const day = new Intl.DateTimeFormat(config.locale, { day: "numeric", month: "short", year: "numeric" });
const exact = new Intl.DateTimeFormat(config.locale, { dateStyle: "long", timeStyle: "short" });
const relative = new Intl.RelativeTimeFormat(config.locale, { numeric: "auto" });

export const fullDate = (iso) => (iso ? exact.format(new Date(iso)) : "");

/** « il y a 2 heures », puis la date au-delà d'une semaine. */
export function shortDate(iso) {
  if (!iso) return "";
  const minutes = Math.round((new Date(iso) - Date.now()) / 60000);
  if (minutes > -1) return t("just_now");
  if (minutes > -60) return relative.format(minutes, "minute");
  if (minutes > -1440) return relative.format(Math.round(minutes / 60), "hour");
  if (minutes > -10080) return relative.format(Math.round(minutes / 1440), "day");
  return day.format(new Date(iso));
}

export function duration(seconds) {
  const pad = (value) => String(value).padStart(2, "0");
  return `${pad(Math.floor(seconds / 3600))}:${pad(Math.floor(seconds / 60) % 60)}:${pad(seconds % 60)}`;
}

export const priorityName = (id) => config.priorities.find((priority) => priority.id === id)?.name ?? "";

export const priorityChoices = config.priorities.map(({ id, name }) => ({ value: id, label: name }));

/** 0 à 3 : intensité affichée, quel que soit le nombre de priorités. */
export function priorityLevel(id) {
  const index = config.priorities.findIndex((priority) => priority.id === id);
  return index < 0 ? 0 : Math.round((index / Math.max(1, config.priorities.length - 1)) * 3);
}

export const statusName = (status) => t(`status_${status}`);
