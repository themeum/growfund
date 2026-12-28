import '@testing-library/jest-dom';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { useForm, type UseFormReturn } from 'react-hook-form';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { Form, FormControl, FormField, FormItem, FormLabel } from '@/components/ui/form';

interface Values {
  first: string;
  second: string;
}

let form: UseFormReturn<Values>;

const TestForm = () => {
  form = useForm<Values>({ defaultValues: { first: '', second: '' } });

  return (
    <Form {...form}>
      <form onSubmit={form.handleSubmit(vi.fn())}>
        {(['first', 'second'] as const).map((name) => (
          <FormField
            key={name}
            control={form.control}
            name={name}
            rules={{ required: true }}
            render={({ field }) => (
              <FormItem>
                <FormLabel>{name}</FormLabel>
                <FormControl>
                  <input {...field} />
                </FormControl>
              </FormItem>
            )}
          />
        ))}
        <button type="submit">Save</button>
      </form>
    </Form>
  );
};

describe('scrolling to the first form error', () => {
  const scrollIntoView = vi.fn();

  beforeEach(() => {
    scrollIntoView.mockClear();
    Element.prototype.scrollIntoView = scrollIntoView;
    // jsdom does no layout, so nothing would count as visible.
    vi.spyOn(Element.prototype, 'getClientRects').mockReturnValue([{}] as unknown as DOMRectList);
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('scrolls to the top most invalid field on submit', async () => {
    render(<TestForm />);
    fireEvent.click(screen.getByText('Save'));

    await waitFor(() => {
      expect(scrollIntoView).toHaveBeenCalledTimes(1);
    });
    expect(scrollIntoView.mock.contexts[0]).toBe(screen.getByText('first'));
  });

  it('scrolls when the server rejects a field', async () => {
    render(<TestForm />);
    form.setError('second', { type: 'server', message: 'Taken' });

    await waitFor(() => {
      expect(scrollIntoView).toHaveBeenCalledTimes(1);
    });
    expect(scrollIntoView.mock.contexts[0]).toBe(screen.getByText('second'));
  });

  it('stays put when an error appears without a submit', async () => {
    render(<TestForm />);
    form.setError('second', { type: 'manual', message: 'Nope' });

    await new Promise((resolve) => setTimeout(resolve, 100));
    expect(scrollIntoView).not.toHaveBeenCalled();
  });
});
