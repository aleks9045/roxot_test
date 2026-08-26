package main

import (
	"net/http"
	"net/http/httptest"
	"testing"
)

func TestHandleStat_InvalidPlacement(t *testing.T) {
	tests := []struct {
		name      string
		placement string
	}{
		{
			name:      "empty placement",
			placement: "",
		},
		{
			name:      "missing placement",
			placement: "missing-placement",
		},
	}

	for _, tt := range tests {

		t.Run(tt.name, func(t *testing.T) {
			req := httptest.NewRequest(
				http.MethodGet,
				"/stat?placement="+tt.placement+"&actionType=impression",
				nil,
			)

			rec := httptest.NewRecorder()

			handler := handleStat(nil)
			handler.ServeHTTP(rec, req)

			if rec.Code != http.StatusBadRequest {
				t.Fatalf("expected status %d, got %d", http.StatusBadRequest, rec.Code)
			}
		})

	}
}

func TestHandleStat_InvalidActionType(t *testing.T) {
	tests := []struct {
		name       string
		actionType string
	}{
		{
			name:       "empty action type",
			actionType: "",
		},
		{
			name:       "unknown action",
			actionType: "unknown_action",
		},
	}

	for _, tt := range tests {

		t.Run(tt.name, func(t *testing.T) {
			req := httptest.NewRequest(
				http.MethodGet,
				"/stat?placement=placement-video-main&actionType="+tt.actionType,
				nil,
			)

			rec := httptest.NewRecorder()

			handler := handleStat(nil)
			handler.ServeHTTP(rec, req)

			if rec.Code != http.StatusBadRequest {
				t.Fatalf("expected status %d, got %d", http.StatusBadRequest, rec.Code)
			}
		})

	}
}
