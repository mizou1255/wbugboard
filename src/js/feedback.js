import { reactive } from "vue";
import { t } from "@/js/api";

/** Messages temporaires et demande de confirmation, affichés par Feedback.vue. */
export const feedback = reactive({ toasts: [], question: null });

let nextId = 0;

export function toast(message, type = "success") {
  const id = nextId++;
  feedback.toasts.push({ id, message, type });
  setTimeout(() => dismiss(id), type === "error" ? 7000 : 3500);
}

export function dismiss(id) {
  feedback.toasts = feedback.toasts.filter((item) => item.id !== id);
}

/** Exécute une action ; en cas d'échec, affiche l'erreur et renvoie undefined. */
export async function attempt(action, success) {
  try {
    const result = await action();
    if (success) toast(t(success));
    return result;
  } catch (error) {
    toast(error.message, "error");
  }
}

/** @returns {Promise<boolean>} */
export function ask(message, action, danger = true) {
  return new Promise((resolve) => {
    feedback.question = { message, action, danger, resolve };
  });
}

export function answer(value) {
  feedback.question?.resolve(value);
  feedback.question = null;
}
