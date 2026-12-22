import { zodResolver } from '@hookform/resolvers/zod';
import { __ } from '@wordpress/i18n';
import { parseAsString } from 'nuqs';
import { useForm } from 'react-hook-form';

import { DatePickerField } from '@/components/form/date-picker-field';
import { Container } from '@/components/layouts/container';
import { Page, PageContent, PageHeader, PageSubHeader } from '@/components/layouts/page';
import { Form } from '@/components/ui/form';
import { useAppConfig } from '@/contexts/app-config';
import {
    type AnalyticsFilter,
    AnalyticsFilterSchema,
} from '@/features/analytics/schemas/analytics';
import { CampaignIdProvider } from '@/features/campaigns/contexts/campaignId-context';
import DonationModeOverview from '@/features/overview/components/donation-mode-overview';
import RewardModeOverview from '@/features/overview/components/reward-mode-overview';
import { useFormQuerySync } from '@/hooks/use-form-query-sync';
import { toQueryParamSafe } from '@/lib/date';

const HomePage = () => {
  const { isDonationMode } = useAppConfig();

  const form = useForm<AnalyticsFilter>({
    resolver: zodResolver(AnalyticsFilterSchema),
  });

  useFormQuerySync({
    keyMap: {
      start_date: parseAsString,
      end_date: parseAsString,
    },
    form,
    paramsToForm: (params) => ({
      date_range: {
        from: params.start_date ? new Date(params.start_date) : null,
        to: params.end_date ? new Date(params.end_date) : null,
      },
    }),
    formToParams: (formData) => ({
      start_date: formData.date_range?.from ? toQueryParamSafe(formData.date_range.from) : null,
      end_date: formData.date_range?.to ? toQueryParamSafe(formData.date_range.to) : null,
    }),
    watchFields: ['date_range'],
  });

  return (
    <Page>
      <PageHeader name={__('Home', 'growfund')} />
      <PageContent>
        <Container className="growfund-my-6">
          <Form {...form}>
            <PageSubHeader
              title={__('Overview', 'growfund')}
              action={
                <div>
                  <DatePickerField
                    control={form.control}
                    name="date_range"
                    placeholder={__('Date: Last 30 days', 'growfund')}
                    type="range"
                    showRangePresets
                    clearable
                  />
                </div>
              }
            />
            <CampaignIdProvider>
              {isDonationMode ? <DonationModeOverview /> : <RewardModeOverview />}
            </CampaignIdProvider>
          </Form>
        </Container>
      </PageContent>
    </Page>
  );
};

export default HomePage;
