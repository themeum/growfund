import { useEffect, useRef } from 'react';
import { type Control, type FieldValues, useFormState } from 'react-hook-form';

const FORM_ERROR_ATTRIBUTE = 'data-growfund-form-error';

// How long to wait for an invalid field to show up, e.g. while another form step is rendering.
const WAIT_FOR_FIELD_MS = 2000;

const getServerErrorPaths = (errors: unknown, path = ''): string[] => {
  if (typeof errors !== 'object' || errors === null) return [];

  // A field error, not a group of them. A field may itself be named `type`, hence the string check.
  if ('type' in errors && typeof errors.type === 'string') {
    return errors.type === 'server' ? [path] : [];
  }

  return Object.entries(errors).flatMap(([key, value]) =>
    getServerErrorPaths(value, `${path}.${key}`),
  );
};

// `querySelectorAll` returns in document order, so this is the top most error the user can see.
const scrollToError = (formId: string) => {
  const elements = document.querySelectorAll(`[${FORM_ERROR_ATTRIBUTE}="${formId}"]`);
  const target = Array.from(elements).find((element) => element.getClientRects().length > 0);

  target?.scrollIntoView({ behavior: 'smooth', block: 'center' });

  return !!target;
};

const useScrollToFirstError = <T extends FieldValues>(control: Control<T>, formId: string) => {
  const { errors, submitCount } = useFormState({ control });

  const hasErrors = Object.keys(errors).length > 0;
  const serverErrorPaths = getServerErrorPaths(errors).join();

  const previous = useRef({ submitCount, serverErrorPaths });

  useEffect(() => {
    const isNewSubmit = submitCount > previous.current.submitCount && hasErrors;
    const isNewServerError =
      serverErrorPaths !== '' && serverErrorPaths !== previous.current.serverErrorPaths;

    previous.current = { submitCount, serverErrorPaths };

    if (!isNewSubmit && !isNewServerError) return;

    let observer: MutationObserver | undefined;
    let giveUp: number | undefined;

    const stopWaiting = () => {
      observer?.disconnect();
      window.clearTimeout(giveUp);
    };

    // Deferred so that it runs after react-hook-form has focused an invalid input of its own.
    const start = window.setTimeout(() => {
      if (scrollToError(formId)) return;

      observer = new MutationObserver(() => {
        if (scrollToError(formId)) stopWaiting();
      });
      observer.observe(document.body, { childList: true, subtree: true });
      giveUp = window.setTimeout(stopWaiting, WAIT_FOR_FIELD_MS);
    }, 50);

    return () => {
      window.clearTimeout(start);
      stopWaiting();
    };
  }, [submitCount, serverErrorPaths, hasErrors, formId]);
};

export { FORM_ERROR_ATTRIBUTE, useScrollToFirstError };
