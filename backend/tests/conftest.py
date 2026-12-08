import uuid
from datetime import timedelta
from decimal import Decimal

import pytest
from django.contrib.auth import get_user_model
from django.contrib.auth.models import Group
from django.core.cache import cache
from django.utils import timezone
from rest_framework.test import APIClient

from apps.inventory.models import Batch, Product, Warehouse

TEST_PASSWORD = "TestPass123!"


def unique_value(prefix):
    return f"{prefix}-{uuid.uuid4().hex[:12]}"


@pytest.fixture(autouse=True)
def allow_testserver(settings):
    if "testserver" not in settings.ALLOWED_HOSTS:
        settings.ALLOWED_HOSTS = [*settings.ALLOWED_HOSTS, "testserver"]


@pytest.fixture(autouse=True)
def clear_throttle_cache():
    cache.clear()
    yield
    cache.clear()


@pytest.fixture
def user_factory(db):
    User = get_user_model()

    def create_user(role=None, **kwargs):
        username = kwargs.pop("username", unique_value("user"))
        user = User.objects.create_user(
            username=username,
            email=kwargs.pop("email", f"{username}@example.com"),
            password=kwargs.pop("password", TEST_PASSWORD),
            **kwargs,
        )
        if role:
            roles = (role,) if isinstance(role, str) else tuple(role)
            for role_name in roles:
                group, _ = Group.objects.get_or_create(name=role_name)
                user.groups.add(group)
        return user

    return create_user


@pytest.fixture
def super_admin_user(user_factory):
    return user_factory(role="Super Admin")


@pytest.fixture
def auditor_user(user_factory):
    return user_factory(role="Auditor")


@pytest.fixture
def pharmacist_user(user_factory):
    return user_factory(role="Pharmacist")


@pytest.fixture
def quality_manager_user(user_factory):
    return user_factory(role="Quality Manager")


@pytest.fixture
def auth_client(db):
    def create_client(user):
        client = APIClient()
        response = client.post(
            "/api/accounts/token/",
            {"username": user.username, "password": TEST_PASSWORD},
            format="json",
        )
        assert response.status_code == 200
        tokens = response.json()
        client.credentials(HTTP_AUTHORIZATION=f"Bearer {tokens['access']}")
        return client, tokens

    return create_client


@pytest.fixture
def anonymous_client():
    return APIClient()


@pytest.fixture
def super_admin_client(auth_client, super_admin_user):
    return auth_client(super_admin_user)[0]


@pytest.fixture
def auditor_client(auth_client, auditor_user):
    return auth_client(auditor_user)[0]


@pytest.fixture
def pharmacist_client(auth_client, pharmacist_user):
    return auth_client(pharmacist_user)[0]


@pytest.fixture
def quality_manager_client(auth_client, quality_manager_user):
    return auth_client(quality_manager_user)[0]


@pytest.fixture
def product_factory(db):
    def create_product(**kwargs):
        defaults = {
            "name": unique_value("Product"),
            "sku": unique_value("SKU"),
            "barcode": unique_value("BC"),
            "reorder_level": Decimal("0"),
        }
        defaults.update(kwargs)
        return Product.objects.create(**defaults)

    return create_product


@pytest.fixture
def warehouse_factory(db):
    def create_warehouse(**kwargs):
        defaults = {
            "name": unique_value("Warehouse"),
            "code": unique_value("WH"),
        }
        defaults.update(kwargs)
        return Warehouse.objects.create(**defaults)

    return create_warehouse


@pytest.fixture
def batch_factory(db):
    def create_batch(product, warehouse, **kwargs):
        defaults = {
            "batch_number": unique_value("BATCH"),
            "expiry_date": timezone.localdate() + timedelta(days=365),
            "quantity_on_hand": Decimal("100"),
            "status": "released",
        }
        defaults.update(kwargs)
        return Batch.objects.create(product=product, warehouse=warehouse, **defaults)

    return create_batch
