import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { mount } from '@vue/test-utils';
import { router } from '@inertiajs/vue3';
import SaveSearchButton from '../../resources/js/components/SaveSearchButton.vue';

vi.mock('@inertiajs/vue3', async () => {
    const { h } = await import('vue');

    return {
        router: { post: vi.fn() },
        // A plain anchor stands in for Inertia's Link.
        Link: { props: ['href'], setup: (props, { slots }) => () => h('a', { href: props.href }, slots.default?.()) },
    };
});

describe('SaveSearchButton', () => {
    beforeEach(() => vi.mocked(router.post).mockReset());

    it('is hidden when no filters are applied, since an empty search matches everything', () => {
        const wrapper = mount(SaveSearchButton, {
            props: { filters: { region: '', max_price: null } },
        });

        expect(wrapper.find('button').exists()).toBe(false);
    });

    it('saves the applied filters, leaving out blank ones', async () => {
        const wrapper = mount(SaveSearchButton, {
            props: { filters: { region: 'Leeds', max_price: '300000', min_bedrooms: '' } },
        });

        await wrapper.find('button').trigger('click');

        expect(router.post).toHaveBeenCalledWith(
            '/saved-searches',
            { region: 'Leeds', max_price: '300000' },
            expect.any(Object),
        );
    });

    it('shows the first validation error from the server', async () => {
        const wrapper = mount(SaveSearchButton, { props: { filters: { min_bedrooms: '0' } } });
        await wrapper.find('button').trigger('click');

        // Play the server's side: reject the save with a validation error.
        const [, , options] = vi.mocked(router.post).mock.calls[0];
        options.onError({ criteria: 'Choose at least one thing to search by.' });
        await nextTick();

        expect(wrapper.find('[role="alert"]').text()).toBe('Choose at least one thing to search by.');
    });

    it('shows the search as saved, linking to saved searches, instead of offering to save it again', () => {
        const wrapper = mount(SaveSearchButton, {
            props: { filters: { region: 'Leeds' }, isSaved: true },
        });

        expect(wrapper.find('button').exists()).toBe(false);
        expect(wrapper.find('a').attributes('href')).toBe('/saved-searches');
        expect(wrapper.find('a').text()).toContain('Saved');
    });
});
