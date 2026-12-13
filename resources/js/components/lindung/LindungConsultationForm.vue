<script setup>
/**
 * The Neekah Lindung consultation request, in three short steps: what to
 * protect, a few basics (smoking, age, negeri, income band), who you are. It is still one ordinary form that
 * posts once, so the server validates, records the consent evidence and
 * redirects; the steps only decide which fields are on screen.
 *
 * It asks whether the customer smokes, because that sets the contribution,
 * but never for medical history.
 */
import { computed, ref } from 'vue';
import LindungIcon from './LindungIcon.vue';
import UiField from '../ui/UiField.vue';
import UiPhoneField from '../ui/UiPhoneField.vue';
import UiSelect from '../ui/UiSelect.vue';
import UiTextarea from '../ui/UiTextarea.vue';
import UiTurnstile from '../ui/UiTurnstile.vue';

const props = defineProps({
    action: { type: String, required: true },
    csrf: { type: String, required: true },
    privacyUrl: { type: String, required: true },
    turnstileSiteKey: { type: String, default: null },
    /** [{ value, label, icon }] */
    categories: { type: Array, required: true },
    smokerStatuses: { type: Array, required: true },
    states: { type: Array, required: true },
    incomes: { type: Array, required: true },
    /** { min, max } years, the same bounds the server checks. */
    ageRange: { type: Object, required: true },
    maritalStatuses: { type: Array, required: true },
    budgetRanges: { type: Array, required: true },
    contactTimes: { type: Array, required: true },
    /** [{ name, text, required }] in the order they are shown. */
    consents: { type: Array, required: true },
    old: { type: Object, default: () => ({}) },
    errors: { type: Object, default: () => ({}) },
});

const form = ref({
    category: props.old.category ?? '',
    full_name: props.old.full_name ?? '',
    phone: props.old.phone ?? '',
    email: props.old.email ?? '',
    smoker_status: props.old.smoker_status ?? '',
    state: props.old.state ?? '',
    monthly_income: props.old.monthly_income ?? '',
    marital_status: props.old.marital_status ?? '',
    budget_range: props.old.budget_range ?? '',
    preferred_contact_time: props.old.preferred_contact_time ?? '',
    message: props.old.message ?? '',
});

/** Date of birth is picked as day, month and year, and posted as one Y-m-d value. */
const [oldYear, oldMonth, oldDay] = (props.old.date_of_birth ?? '').split('-');
const birth = ref({ day: oldDay ?? '', month: oldMonth ?? '', year: oldYear ?? '' });
const dateOfBirth = computed(() => (birth.value.day && birth.value.month && birth.value.year ? `${birth.value.year}-${birth.value.month}-${birth.value.day}` : ''));

const pad = (number) => String(number).padStart(2, '0');
const thisYear = new Date().getFullYear();
const days = Array.from({ length: 31 }, (_, index) => pad(index + 1));
const monthName = new Intl.DateTimeFormat(document.documentElement.lang || 'ms', { month: 'long' });
const months = Array.from({ length: 12 }, (_, index) => ({ value: pad(index + 1), label: monthName.format(new Date(2000, index, 1)) }));
const years = Array.from({ length: props.ageRange.max - props.ageRange.min + 1 }, (_, index) => String(thisYear - props.ageRange.min - index));

const ticked = ref(Object.fromEntries(props.consents.map((consent) => [consent.name, ['1', 1, true, 'on'].includes(props.old[consent.name])])));

/** Which step each field lives on, so a refused submission opens the right one. */
const STEP_FIELDS = [
    ['category'],
    ['smoker_status', 'date_of_birth', 'state', 'monthly_income'],
    ['full_name', 'phone', 'email', 'preferred_contact_time', 'marital_status', 'budget_range', 'message', 'cf-turnstile-response', ...props.consents.map((consent) => consent.name)],
];
const TOTAL = STEP_FIELDS.length;

const firstErrorStep = STEP_FIELDS.findIndex((fields) => fields.some((field) => props.errors[field]));
// A category page arrives with its category already chosen, so it opens on step two.
const step = ref(firstErrorStep >= 0 ? firstErrorStep : (form.value.category ? 1 : 0));
const missing = ref(false);

const canContinue = computed(() => (step.value === 0
    ? form.value.category !== ''
    : form.value.smoker_status !== '' && dateOfBirth.value !== '' && form.value.state !== '' && form.value.monthly_income !== ''));

/** The optional extras start open only when one of them was refused or already filled. */
const showExtras = ref(['marital_status', 'budget_range', 'message'].some((field) => props.errors[field] || props.old[field]));

const selectClass = (error) => [
    'w-full rounded-xl border bg-surface px-4 py-2.5 text-sm focus:border-brand-400 focus:ring-2 focus:ring-brand-400/40 focus:outline-none',
    error ? 'border-brand-400' : 'border-line',
];

const next = () => {
    missing.value = !canContinue.value;

    if (!missing.value) {
        step.value = Math.min(step.value + 1, TOTAL - 1);
    }
};

const back = () => {
    missing.value = false;
    step.value = Math.max(step.value - 1, 0);
};

/** Picking what to protect is the whole of step one, so it moves straight on. */
const pick = (value) => {
    form.value.category = value;
    missing.value = false;
    step.value = 1;
};
</script>

<template>
    <form :action="action" method="POST" class="flex min-w-0 flex-col gap-5 rounded-3xl border border-gold-300 bg-surface-raised p-5 text-left shadow-xl shadow-brand-900/5 sm:p-7">
        <input type="hidden" name="_token" :value="csrf">
        <input type="hidden" name="category" :value="form.category">

        <div class="flex items-center justify-between gap-3">
            <p class="font-display text-lg font-semibold">{{ $t('lindung.form_title') }}</p>
            <span class="shrink-0 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">{{ $t('lindung.step_of', { step: step + 1, total: TOTAL }) }}</span>
        </div>
        <div class="flex gap-1.5" aria-hidden="true">
            <span v-for="index in TOTAL" :key="index" :class="['h-1 flex-1 rounded-full transition', index - 1 <= step ? 'bg-brand-600' : 'bg-line']"></span>
        </div>

        <!-- Step 1: what to protect. -->
        <fieldset v-show="step === 0" class="flex min-w-0 flex-col">
            <legend class="mb-3 font-semibold">{{ $t('lindung.step_protect') }}</legend>
            <div class="grid gap-2 sm:grid-cols-2">
                <button
                    v-for="category in categories"
                    :key="category.value"
                    type="button"
                    :aria-pressed="form.category === category.value"
                    :class="[
                        'flex min-w-0 items-center gap-3 rounded-2xl border px-4 py-3 text-left text-sm font-medium transition',
                        form.category === category.value ? 'border-brand-500 bg-brand-50 text-brand-800 ring-1 ring-brand-500' : 'border-line hover:border-brand-300',
                    ]"
                    @click="pick(category.value)"
                >
                    <span :class="['flex size-9 shrink-0 items-center justify-center rounded-xl', form.category === category.value ? 'bg-brand-600 text-white' : 'bg-brand-50 text-brand-700']">
                        <LindungIcon :name="category.icon" />
                    </span>
                    <span class="min-w-0">{{ category.label }}</span>
                </button>
            </div>
            <p v-if="errors.category || (missing && step === 0)" class="mt-2 text-xs text-red-700">{{ errors.category || $t('lindung.pick_one') }}</p>
        </fieldset>

        <!-- Step 2: the basics a consultant needs to suggest a plan. -->
        <fieldset v-show="step === 1" class="flex min-w-0 flex-col gap-5">
            <legend class="mb-3 font-semibold">{{ $t('lindung.step_basics') }}</legend>

            <input type="hidden" name="smoker_status" :value="form.smoker_status">
            <div class="grid grid-cols-2 gap-3" role="group" :aria-label="$t('lindung.smoker_status')">
                <button
                    v-for="option in smokerStatuses"
                    :key="option.value"
                    type="button"
                    :aria-pressed="form.smoker_status === option.value"
                    :class="[
                        'rounded-2xl border px-4 py-3.5 text-sm font-medium transition',
                        form.smoker_status === option.value ? 'border-brand-600 bg-brand-50 text-brand-800 ring-1 ring-brand-600' : 'border-line hover:border-brand-300',
                    ]"
                    @click="form.smoker_status = option.value"
                >{{ option.label }}</button>
            </div>
            <p v-if="errors.smoker_status" class="-mt-3 text-xs text-brand-700">{{ errors.smoker_status }}</p>

            <div class="flex min-w-0 flex-col gap-1.5">
                <span id="lindung-dob" class="text-sm font-medium">{{ $t('lindung.date_of_birth') }}</span>
                <input type="hidden" name="date_of_birth" :value="dateOfBirth">
                <div class="grid grid-cols-3 gap-2" role="group" aria-labelledby="lindung-dob">
                    <select v-model="birth.day" :aria-label="$t('lindung.day')" class="nk-select pr-10" :class="selectClass(errors.date_of_birth)">
                        <option value="">{{ $t('lindung.day') }}</option>
                        <option v-for="day in days" :key="day" :value="day">{{ Number(day) }}</option>
                    </select>
                    <select v-model="birth.month" :aria-label="$t('lindung.month')" class="nk-select pr-10" :class="selectClass(errors.date_of_birth)">
                        <option value="">{{ $t('lindung.month') }}</option>
                        <option v-for="month in months" :key="month.value" :value="month.value">{{ month.label }}</option>
                    </select>
                    <select v-model="birth.year" :aria-label="$t('lindung.year')" class="nk-select pr-10" :class="selectClass(errors.date_of_birth)">
                        <option value="">{{ $t('lindung.year') }}</option>
                        <option v-for="year in years" :key="year" :value="year">{{ year }}</option>
                    </select>
                </div>
                <span v-if="errors.date_of_birth" class="text-xs text-brand-700">{{ errors.date_of_birth }}</span>
            </div>

            <UiSelect v-model="form.state" :label="$t('lindung.state')" name="state" :options="states" :placeholder="$t('lindung.choose')" :error="errors.state" />
            <UiSelect v-model="form.monthly_income" :label="$t('lindung.monthly_income')" name="monthly_income" :options="incomes" :placeholder="$t('lindung.choose')" :error="errors.monthly_income" />

            <p v-if="missing && step === 1" class="text-xs text-red-700">{{ $t('lindung.fill_all') }}</p>
        </fieldset>

        <!-- Step 3: who you are, and the consents. -->
        <fieldset v-show="step === 2" class="flex min-w-0 flex-col gap-4">
            <legend class="mb-3 font-semibold">{{ $t('lindung.step_contact') }}</legend>
            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                <UiField v-model="form.full_name" class="sm:col-span-2" :label="$t('lindung.full_name')" name="full_name" autocomplete="name" :error="errors.full_name" :required="step === 2" />
                <UiPhoneField v-model="form.phone" :label="$t('lindung.phone')" name="phone" :error="errors.phone" :required="step === 2" />
                <UiField v-model="form.email" :label="$t('lindung.email')" name="email" type="email" autocomplete="email" :help="$t('lindung.optional')" :error="errors.email" />
                <UiSelect
                    v-model="form.preferred_contact_time"
                    class="sm:col-span-2"
                    :label="$t('lindung.contact_time')"
                    name="preferred_contact_time"
                    :options="contactTimes"
                    :placeholder="$t('lindung.choose')"
                    :error="errors.preferred_contact_time"
                    :required="step === 2"
                />
            </div>

            <div class="flex min-w-0 flex-col gap-4">
                <button type="button" class="self-start text-sm font-medium text-brand-700 underline underline-offset-4" :aria-expanded="showExtras" @click="showExtras = !showExtras">
                    {{ showExtras ? $t('lindung.hide_extras') : $t('lindung.show_extras') }}
                </button>
                <div v-show="showExtras" class="grid min-w-0 gap-4 sm:grid-cols-2">
                    <UiSelect v-model="form.marital_status" :label="$t('lindung.marital_status')" name="marital_status" :options="maritalStatuses" :placeholder="$t('lindung.optional')" :error="errors.marital_status" />
                    <UiSelect v-model="form.budget_range" :label="$t('lindung.budget_range')" name="budget_range" :options="budgetRanges" :placeholder="$t('lindung.optional')" :error="errors.budget_range" />
                    <UiTextarea
                        v-model="form.message"
                        class="sm:col-span-2"
                        :label="$t('lindung.message')"
                        name="message"
                        :rows="3"
                        :placeholder="$t('lindung.message_placeholder')"
                        :help="$t('lindung.message_help')"
                        :error="errors.message"
                    />
                </div>
            </div>

            <div class="flex flex-col gap-3 rounded-2xl bg-surface-muted p-4">
                <label v-for="consent in consents" :key="consent.name" class="flex items-start gap-3 text-sm">
                    <input v-model="ticked[consent.name]" type="checkbox" :name="consent.name" value="1" class="mt-1 shrink-0 accent-brand-600" :required="consent.required && step === 2">
                    <span class="min-w-0">
                        {{ consent.text }}
                        <span v-if="!consent.required" class="text-ink-muted">({{ $t('lindung.optional') }})</span>
                        <span v-if="errors[consent.name]" class="mt-1 block text-xs text-red-700">{{ errors[consent.name] }}</span>
                    </span>
                </label>
                <a :href="privacyUrl" class="self-start text-sm font-medium text-brand-700 underline underline-offset-4" target="_blank" rel="noopener">{{ $t('lindung.read_privacy') }}</a>
            </div>

            <UiTurnstile v-if="turnstileSiteKey" :site-key="turnstileSiteKey" />
            <p v-if="errors['cf-turnstile-response']" class="text-xs text-red-700">{{ errors['cf-turnstile-response'] }}</p>
        </fieldset>

        <div v-if="step > 0" class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
            <button type="button" class="rounded-full px-5 py-3 text-sm font-medium text-ink-muted transition hover:bg-surface-muted" @click="back">{{ $t('lindung.back') }}</button>
            <button v-if="step < TOTAL - 1" type="button" class="w-full rounded-full bg-brand-600 px-8 py-3 text-sm font-semibold text-white shadow-lg shadow-brand-600/20 transition hover:bg-brand-700 sm:w-auto" @click="next">{{ $t('lindung.next') }}</button>
            <button v-else type="submit" class="w-full rounded-full bg-brand-600 px-8 py-3 text-sm font-semibold text-white shadow-lg shadow-brand-600/20 transition hover:bg-brand-700 sm:w-auto">{{ $t('lindung.submit') }}</button>
        </div>

        <p class="text-center text-xs text-ink-muted">{{ $t('lindung.reassurance') }}</p>
    </form>
</template>
