import type { FormValues, OptionSource } from "@/components/resource/fields";

type Row = Record<string, never>;
const nested = (row: Row, key: string, field = "name") => (row[key] as Record<string, string> | null)?.[field] ?? "";

const byName = (url: string): OptionSource => ({ url, label: (row) => row["name"] });

export const sources = {
  branches: byName("branches"),
  academicYears: byName("academic-years"),
  educationLevels: byName("education-levels"),
  programs: byName("academic-programs"),
  subjects: { ...byName("subjects"), search: true },
  classrooms: byName("classrooms"),
  periods: byName("academic-periods"),
  expenseCategories: byName("expense-categories"),
  institutions: { ...byName("institutions"), search: true },
  plans: byName("plans"),
  people: byName("users/directory"),
  classGroups: {
    url: "class-groups",
    label: (row) => `${row["name"]} (${nested(row, "academic_year")})`,
  },
  /** O valor é o id do utilizador, usado como teacher_id em turmas e horários. */
  teachers: { url: "teachers", value: "user_id", label: (row) => nested(row, "user"), params: () => ({ status: "active" }), search: true },
  students: { url: "students", label: (row) => `${row["name"]} (${row["student_number"]})`, search: true },
  parents: { url: "users", label: (row) => `${row["name"]} (${row["email"]})`, params: () => ({ role: "parent" }), search: true },
  openFees: {
    url: "fees",
    label: (row) => `${nested(row, "student")} - ${row["name"]} (${row["due_date"]})`,
    params: () => ({ status: "open" }),
    search: true,
  },
  discounts: { url: "discounts", label: (row) => `${row["name"]} (${row["code"]})`, params: () => ({ is_active: true }) },
  offerings: {
    url: "course-offerings",
    label: (row) => `${nested(row, "subject")} - ${nested(row, "class_group")}`,
    params: (values: FormValues) => ({ class_group_id: values.class_group_id as string }),
  },
} satisfies Record<string, OptionSource>;
