def test_token_obtain_and_me(auth_client, pharmacist_user):
    client, tokens = auth_client(pharmacist_user)

    assert "access" in tokens
    assert "refresh" in tokens

    response = client.get("/api/accounts/me/")

    assert response.status_code == 200
    data = response.json()
    assert data["username"] == pharmacist_user.username
    assert "Pharmacist" in data["roles"]


def test_refresh_rotation_blacklists_old_token(auth_client, pharmacist_user, anonymous_client):
    _, tokens = auth_client(pharmacist_user)
    old_refresh = tokens["refresh"]

    rotated = anonymous_client.post(
        "/api/accounts/token/refresh/",
        {"refresh": old_refresh},
        format="json",
    )

    assert rotated.status_code == 200
    rotated_tokens = rotated.json()
    assert rotated_tokens["refresh"] != old_refresh
    assert "access" in rotated_tokens

    reused = anonymous_client.post(
        "/api/accounts/token/refresh/",
        {"refresh": old_refresh},
        format="json",
    )

    assert reused.status_code == 401

    fresh = anonymous_client.post(
        "/api/accounts/token/refresh/",
        {"refresh": rotated_tokens["refresh"]},
        format="json",
    )

    assert fresh.status_code == 200


def test_token_verify(auth_client, pharmacist_user, anonymous_client):
    _, tokens = auth_client(pharmacist_user)

    valid = anonymous_client.post(
        "/api/accounts/token/verify/",
        {"token": tokens["access"]},
        format="json",
    )

    assert valid.status_code == 200

    invalid = anonymous_client.post(
        "/api/accounts/token/verify/",
        {"token": "not-a-jwt"},
        format="json",
    )

    assert invalid.status_code == 401


def test_logout_blacklists_refresh_token(auth_client, pharmacist_user, anonymous_client):
    client, tokens = auth_client(pharmacist_user)

    response = client.post(
        "/api/accounts/logout/",
        {"refresh": tokens["refresh"]},
        format="json",
    )

    assert response.status_code == 205

    reused = anonymous_client.post(
        "/api/accounts/token/refresh/",
        {"refresh": tokens["refresh"]},
        format="json",
    )

    assert reused.status_code == 401
