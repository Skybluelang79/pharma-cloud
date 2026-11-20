from rest_framework.permissions import BasePermission, SAFE_METHODS

from .roles import get_user_role_names, has_module_access


class ModuleRolePermission(BasePermission):
    """Require authenticated user to have a role granting access to view.module_name."""
    message = "You do not have permission to access this module."

    def has_permission(self, request, view):
        module = getattr(view, "module_name", None)
        if module is None:
            module = getattr(getattr(view, "cls", None), "module_name", None)
        if module is None:
            for attr in ("view_class", "action"):
                obj = getattr(view, attr, None)
                if obj is not None:
                    module = getattr(obj, "module_name", None)
                    if module:
                        break
        if module is None:
            try:
                cb = request.resolver_match.func
                module = getattr(cb, "module_name", None)
                if module is None:
                    module = getattr(getattr(cb, "cls", None), "module_name", None)
                if module is None:
                    module = getattr(getattr(cb, "view_class", None), "module_name", None)
            except Exception:
                module = None
        if module is None:
            module = getattr(view, "basename", None)
        if not module:
            return bool(request.user and request.user.is_authenticated)
        return has_module_access(request.user, module, request.method)



class IsAdminOrCompanyAdmin(BasePermission):
    message = "Admin privileges required."

    def has_permission(self, request, view):
        user = request.user
        if not user or not user.is_authenticated:
            return False
        if user.is_superuser or user.is_staff:
            return True
        roles = set(get_user_role_names(user))
        return "Super Admin" in roles or "Company Admin" in roles


class ReadOnly(BasePermission):
    def has_permission(self, request, view):
        return request.method in SAFE_METHODS
