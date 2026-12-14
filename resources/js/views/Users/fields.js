// @ts-check
/**
 * CrudModal schema for a user, shared by the list and detail pages.
 * Mirrors App\Http\Requests\UserRequest; select options come from the lookups store.
 *
 * @param {import('../../api').Lookups} lookups
 */
export function userFields({ genders, departments, positions }) {
    return [
        { key: 'first_name', label: 'First name', required: true },
        { key: 'last_name', label: 'Last name', required: true },
        { key: 'username', label: 'Username', required: true },
        { key: 'email', label: 'E-mail', type: 'email', required: true },
        { key: 'password', label: 'Password', type: 'password', required: true, createOnly: true, wide: true },
        { key: 'gender', label: 'Gender', type: 'select', options: genders },
        { key: 'country', label: 'Country' },
        { key: 'address', label: 'Address', wide: true },
        { key: 'department_id', label: 'Department', type: 'select', options: departments },
        // Only positions of the chosen department (the backend enforces the same rule).
        {
            key: 'position_id',
            label: 'Position',
            type: 'select',
            /** @param {{ department_id?: number|null }} form */
            options: form => positions.filter(p => p.department_id === form.department_id),
        },
        { key: 'status', label: 'Status', type: 'toggle', on: 'Active', off: 'Inactive' },
    ];
}

export default userFields;
