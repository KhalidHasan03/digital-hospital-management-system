# Appointment Status Transitions (Phase 3)

Source of truth: `App\Models\Appointment::STATUS_TRANSITIONS` (enforced by `AppointmentService::updateStatus()`).

| From | Allowed To |
|---|---|
| `scheduled` | `checked_in`, `cancelled`, `no_show` |
| `checked_in` | `completed`, `cancelled`, `no_show` |
| `completed` | *(terminal)* |
| `cancelled` | *(terminal)* |
| `no_show` | *(terminal)* |

Notes:
- `checked_in` and `no_show` are kept intentionally (OPD walk-in/check-in and missed appointments).
- Invalid transitions throw a validation error (`Invalid status transition: <from> -> <to>.`).
- OPD registration marks an appointment `checked_in` only when the current status allows that transition.
