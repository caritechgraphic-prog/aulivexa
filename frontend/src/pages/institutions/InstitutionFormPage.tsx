import { useState, useEffect } from "react";
import { Link, useNavigate, useParams } from "react-router-dom";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { apiError } from "@/lib/resource";
import { api } from "@/services/api";

const institutionSchema = z.object({
  name: z.string().min(2, "Nome deve ter pelo menos 2 caracteres"),
  slug: z.string().min(2, "Slug deve ter pelo menos 2 caracteres"),
  email: z.string().email("Email inválido"),
  phone: z.string().optional(),
  address: z.string().optional(),
  status: z.enum(["active", "suspended", "trial", "cancelled"]),
  domain: z.string().optional(),
  admin_name: z.string().optional(),
  admin_email: z.string().email("Email do admin inválido").or(z.literal("")).optional(),
  admin_password: z.string().min(8, "Senha deve ter pelo menos 8 caracteres").or(z.literal("")).optional(),
}).refine((data) => !(data.admin_name || data.admin_email || data.admin_password) || (data.admin_name && data.admin_email && data.admin_password), {
  message: "Preencha nome, email e senha do administrador, ou deixe os três vazios",
  path: ["admin_name"],
});

type InstitutionForm = z.infer<typeof institutionSchema>;

export function InstitutionFormPage() {
  const navigate = useNavigate();
  const params = useParams();
  const isEditing = !!params.id;
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const {
    register,
    handleSubmit,
    setValue,
    formState: { errors },
  } = useForm<InstitutionForm>({
    resolver: zodResolver(institutionSchema),
    defaultValues: {
      status: "trial",
      admin_name: "",
      admin_email: "",
      admin_password: "",
    },
  });

  const fetchInstitution = async (id: string) => {
    setIsLoading(true);
    try {
      const response = await api.get(`/v1/institutions/${id}`);
      const institution = response.data;
      setValue("name", institution.name);
      setValue("slug", institution.slug);
      setValue("email", institution.email);
      setValue("phone", institution.phone || "");
      setValue("address", institution.address || "");
      setValue("status", institution.status);
      if (institution.domains && institution.domains.length > 0) {
        setValue("domain", institution.domains[0].domain);
      }
    } catch (err) {
      setError(apiError(err));
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    if (params.id) {
      fetchInstitution(params.id);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [params.id]);

  const onSubmit = async (data: InstitutionForm) => {
    setError(null);
    setIsSubmitting(true);

    try {
      const payload = {
        name: data.name,
        slug: data.slug,
        email: data.email,
        phone: data.phone,
        address: data.address,
        status: data.status,
        domain: data.domain,
        admin: data.admin_name ? {
          name: data.admin_name,
          email: data.admin_email,
          password: data.admin_password,
        } : undefined,
      };

      if (isEditing) {
        await api.put(`/v1/institutions/${params.id}`, payload);
      } else {
        await api.post("/v1/institutions", payload);
      }

      navigate("/institutions");
    } catch (err) {
      setError(apiError(err));
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isLoading) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <i className="fas fa-spinner fa-spin text-3xl text-primary-500" />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">
            {isEditing ? "Editar Instituição" : "Nova Instituição"}
          </h1>
          <p className="text-gray-600 mt-1">
            {isEditing
              ? "Atualize as informações da instituição"
              : "Crie uma nova instituição na plataforma"}
          </p>
        </div>
        <Link
          to="/institutions"
          className="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors"
        >
          <i className="fas fa-arrow-left w-5 h-5 mr-2" />
          Voltar
        </Link>
      </div>

      <form onSubmit={handleSubmit(onSubmit)} className="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-6">
        {error && (
          <div className="bg-red-50 text-red-600 p-4 rounded-lg text-sm">
            {error}
          </div>
        )}

        <div>
          <h2 className="text-lg font-semibold text-gray-900 mb-4">Informações Básicas</h2>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label htmlFor="name" className="block text-sm font-medium text-gray-700 mb-1">
                Nome da Instituição *
              </label>
              <input
                id="name"
                {...register("name")}
                type="text"
                className={`w-full px-3 py-2 border rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500 ${
                  errors.name ? "border-red-500" : "border-gray-300"
                }`}
              />
              {errors.name && <p className="mt-1 text-sm text-red-600">{errors.name.message}</p>}
            </div>

            <div>
              <label htmlFor="slug" className="block text-sm font-medium text-gray-700 mb-1">
                Slug *
              </label>
              <input
                id="slug"
                {...register("slug")}
                type="text"
                className={`w-full px-3 py-2 border rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500 ${
                  errors.slug ? "border-red-500" : "border-gray-300"
                }`}
              />
              {errors.slug && <p className="mt-1 text-sm text-red-600">{errors.slug.message}</p>}
              <p className="mt-1 text-xs text-gray-500">Identificador único para URLs (ex: minha-escola)</p>
            </div>

            <div>
              <label htmlFor="email" className="block text-sm font-medium text-gray-700 mb-1">
                Email *
              </label>
              <input
                id="email"
                {...register("email")}
                type="email"
                className={`w-full px-3 py-2 border rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500 ${
                  errors.email ? "border-red-500" : "border-gray-300"
                }`}
              />
              {errors.email && <p className="mt-1 text-sm text-red-600">{errors.email.message}</p>}
            </div>

            <div>
              <label htmlFor="phone" className="block text-sm font-medium text-gray-700 mb-1">
                Telefone
              </label>
              <input
                id="phone"
                {...register("phone")}
                type="tel"
                className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
              />
            </div>

            <div className="md:col-span-2">
              <label htmlFor="address" className="block text-sm font-medium text-gray-700 mb-1">
                Endereço
              </label>
              <textarea
                id="address"
                {...register("address")}
                rows={3}
                className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
              />
            </div>
          </div>
        </div>

        <div>
          <h2 className="text-lg font-semibold text-gray-900 mb-4">Domínio Personalizado</h2>
          <div>
            <label htmlFor="domain" className="block text-sm font-medium text-gray-700 mb-1">
              Domínio (opcional)
            </label>
            <input
              id="domain"
              {...register("domain")}
              type="text"
              placeholder="escola.aulivexa.com"
              className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
            />
            <p className="mt-1 text-xs text-gray-500">Configure um domínio personalizado para a instituição acessar a plataforma</p>
          </div>
        </div>

        {!isEditing && (
          <div>
            <h2 className="text-lg font-semibold text-gray-900 mb-4">Administrador Inicial</h2>
            <p className="text-sm text-gray-500 mb-4">Crie o usuário administrador principal da instituição (opcional)</p>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label htmlFor="admin_name" className="block text-sm font-medium text-gray-700 mb-1">
                  Nome
                </label>
                <input
                  id="admin_name"
                  {...register("admin_name")}
                  type="text"
                  className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
                />
                {errors.admin_name && <p className="mt-1 text-sm text-red-600">{errors.admin_name.message}</p>}
              </div>

              <div>
                <label htmlFor="admin_email" className="block text-sm font-medium text-gray-700 mb-1">
                  Email
                </label>
                <input
                  id="admin_email"
                  {...register("admin_email")}
                  type="email"
                  className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
                />
                {errors.admin_email && <p className="mt-1 text-sm text-red-600">{errors.admin_email.message}</p>}
              </div>

              <div>
                <label htmlFor="admin_password" className="block text-sm font-medium text-gray-700 mb-1">
                  Senha
                </label>
                <input
                  id="admin_password"
                  {...register("admin_password")}
                  type="password"
                  className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
                />
                {errors.admin_password && <p className="mt-1 text-sm text-red-600">{errors.admin_password.message}</p>}
              </div>
            </div>
          </div>
        )}

        <div>
          <h2 className="text-lg font-semibold text-gray-900 mb-4">Status</h2>
          <div>
            <label htmlFor="status" className="block text-sm font-medium text-gray-700 mb-1">
              Status da Instituição
            </label>
            <select
              id="status"
              {...register("status")}
              className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
            >
              <option value="trial">Teste</option>
              <option value="active">Ativo</option>
              <option value="suspended">Suspenso</option>
              <option value="cancelled">Cancelado</option>
            </select>
          </div>
        </div>

        <div className="flex justify-end space-x-4 pt-4 border-t border-gray-200">
          <Link
            to="/institutions"
            className="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors"
          >
            Cancelar
          </Link>
          <button
            type="submit"
            disabled={isSubmitting}
            className="inline-flex items-center px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {isSubmitting ? (
              <>
                <i className="fas fa-spinner fa-spin -ml-1 mr-2 h-5 w-5 text-white" />
                Salvando...
              </>
            ) : (
              isEditing ? "Atualizar" : "Criar"
            )}
          </button>
        </div>
      </form>
    </div>
  );
}
